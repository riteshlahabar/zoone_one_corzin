<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SuperCategoryType;
use App\Models\Category;
use App\Models\SuperCategory;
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

    private SuperCategory $product;

    private SuperCategory $services;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = SuperCategory::forType(SuperCategoryType::Product);
        $this->services = SuperCategory::forType(SuperCategoryType::Service);
        $this->product->forceFill(['is_active' => true, 'image_path' => 'super-categories/Prod01.webp'])->save();
        $this->services->forceFill(['is_active' => true])->save();

        $this->category($this->product, 'Fruits', 'fruits', 'categories/Fruit01.png');
        $this->category($this->product, 'Bare', 'bare', null);
        $this->category($this->product, 'Evil', 'evil', 'https://evil.test/x.png');
        $this->category($this->services, 'Plumbing', 'plumbing', 'categories/Plumb01.jpg');
    }

    public function test_home_tiles_show_the_image_or_the_placeholder(): void
    {
        $this->get(route('customer.home'))->assertOk()
            ->assertSee('/storage/categories/Fruit01.png', false)
            ->assertSee(self::PLACEHOLDER, false)
            ->assertDontSee('evil.test', false);
    }

    public function test_all_categories_page_shows_category_and_super_category_images(): void
    {
        $this->get(route('customer.categories'))->assertOk()
            ->assertSee('/storage/categories/Fruit01.png', false)
            ->assertSee('/storage/super-categories/Prod01.webp', false)
            ->assertSee(self::PLACEHOLDER, false)
            ->assertDontSee('evil.test', false);
    }

    public function test_category_listing_header_shows_its_image(): void
    {
        $this->get(route('customer.catalog', ['category' => 'fruits']))->assertOk()
            ->assertSee('/storage/categories/Fruit01.png', false);

        $this->get(route('customer.catalog', ['category' => 'evil']))->assertOk()
            ->assertSee(self::PLACEHOLDER, false)
            ->assertDontSee('evil.test', false);
    }

    public function test_services_and_offers_pages_render_images(): void
    {
        $this->get(route('customer.services'))->assertOk()
            ->assertSee('/storage/categories/Plumb01.jpg', false);

        $this->get(route('customer.offers'))->assertOk()
            ->assertSee('/storage/super-categories/Prod01.webp', false);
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

        $this->assertStringEndsWith('/storage/categories/Ab9.jpeg', (string) CategoryImageUrl::for('categories/Ab9.jpeg'));
        $this->assertStringEndsWith('/storage/super-categories/Z1.webp', (string) CategoryImageUrl::for('super-categories/Z1.webp'));
    }

    private function category(SuperCategory $vertical, string $name, string $slug, ?string $image): void
    {
        Category::query()->create([
            'super_category_id' => $vertical->id, 'name' => $name, 'slug' => $slug,
            'image_path' => $image, 'sort_order' => 0, 'is_active' => true,
        ]);
    }
}
