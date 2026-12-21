<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Support\CategoryImageUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Storefront side of category images: home tiles, /categories, the
 * /c/{slug} header, /services tiles and the /offers tabs show the uploaded
 * image, or the neutral placeholder. Only our own stored paths ever render.
 */
final class CategoryImagesStorefrontSmokeTest extends TestCase
{
    use RefreshDatabase;

    private const PLACEHOLDER = 'assets/customer/placeholder.svg';

    protected function setUp(): void
    {
        parent::setUp();

        $this->category(BusinessType::Product, 'Fruits', 'fruits', 'categories/Fruit01.png');
        $this->category(BusinessType::Product, 'Bare', 'bare', null);
        $this->category(BusinessType::Product, 'Evil', 'evil', 'https://evil.test/x.png');
        $this->category(BusinessType::Service, 'Plumbing', 'plumbing', 'categories/Plumb01.jpg');
    }

    public function test_home_tiles_show_the_image_or_the_placeholder(): void
    {
        $this->get(route('customer.home'))->assertOk()
            ->assertSee('/uploads/categories/Fruit01.png', false)
            ->assertSee(self::PLACEHOLDER, false)
            ->assertDontSee('evil.test', false);
    }

    public function test_all_categories_page_shows_category_images(): void
    {
        $this->get(route('customer.categories'))->assertOk()
            ->assertSee('/uploads/categories/Fruit01.png', false)
            ->assertSee(self::PLACEHOLDER, false)
            ->assertDontSee('evil.test', false);
    }

    public function test_category_listing_header_shows_its_image(): void
    {
        $this->get(route('customer.catalog', ['category' => 'fruits']))->assertOk()
            ->assertSee('/uploads/categories/Fruit01.png', false);

        $this->get(route('customer.catalog', ['category' => 'evil']))->assertOk()
            ->assertSee(self::PLACEHOLDER, false)
            ->assertDontSee('evil.test', false);
    }

    public function test_a_subcategory_page_shows_its_marketplace_category_image(): void
    {
        foreach (['fruits' => null, 'bare' => 'categories/OldSub01.png'] as $parent => $ownImage) {
            Category::query()->create([
                'parent_id' => Category::query()->where('slug', $parent)->sole()->id, 'name' => 'Sub '.$parent,
                'slug' => 'sub-'.$parent, 'image_path' => $ownImage, 'sort_order' => 0, 'is_active' => true,
            ]);
        }

        $this->get(route('customer.catalog', ['category' => 'sub-fruits']))->assertOk()
            ->assertSee('/uploads/categories/Fruit01.png', false);

        // No image on the category: the placeholder, not a picture the admin can no longer see.
        $this->get(route('customer.catalog', ['category' => 'sub-bare']))->assertOk()
            ->assertSee(self::PLACEHOLDER, false)->assertDontSee('OldSub01.png', false);
    }

    public function test_services_and_offers_pages_render_images(): void
    {
        $this->get(route('customer.services'))->assertOk()
            ->assertSee('/uploads/categories/Plumb01.jpg', false);

        // Business-type tabs carry no image of their own: the placeholder shows.
        $this->get(route('customer.offers'))->assertOk()
            ->assertSee(self::PLACEHOLDER, false);
    }

    public function test_unsafe_paths_are_refused(): void
    {
        foreach ([
            '../.env', 'categories/../.env', 'categories/a/b.png', 'categories/x.svg',
            'categories/x.php', 'items/1/abc.png', 'https://evil.test/a.png',
            '//evil.test/a.png', 'javascript:alert(1)', '/etc/passwd', '', null,
        ] as $bad) {
            $this->assertNull(CategoryImageUrl::for($bad), (string) $bad);
            $this->assertStringEndsWith(self::PLACEHOLDER, CategoryImageUrl::orPlaceholder($bad));
        }

        $this->assertStringEndsWith('/uploads/categories/Ab9.jpeg', (string) CategoryImageUrl::for('categories/Ab9.jpeg'));
        $this->assertStringEndsWith('/uploads/super-categories/Z1.webp', (string) CategoryImageUrl::for('super-categories/Z1.webp'));
    }

    private function category(BusinessType $type, string $name, string $slug, ?string $image): void
    {
        Category::query()->create([
            'business_type' => $type->value, 'name' => $name, 'slug' => $slug,
            'image_path' => $image, 'sort_order' => 0, 'is_active' => true,
        ]);
    }
}
