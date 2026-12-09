<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SuperCategoryType;
use App\Models\Category;
use App\Models\SuperCategory;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\CategoryDirectory;
use Tests\TestCase;

/**
 * `/categories` — the public category directory.
 *
 * Driven over real HTTP as a guest, not through Livewire alone, because the
 * whole point of this screen is that it is reachable without an account and
 * through the web middleware group. The three things it must never do are
 * asserted explicitly: show a switched-off vertical, show a switched-off
 * category, or print its own header or footer.
 *
 *   php artisan test --filter=CustomerCategoriesSmokeTest
 */
final class CustomerCategoriesSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The three fixed rows: Product (1) and Services (2) live, Both (3) off.
        $food = $this->typedVertical(SuperCategoryType::Product, true, 9900);
        $water = $this->typedVertical(SuperCategoryType::Service, true, 0, subscription: true);
        $hidden = $this->typedVertical(SuperCategoryType::Both, false);

        $biryani = $this->makeCategory($food, 'Biryani', 'biryani');
        $this->makeCategory($food, 'Retired Snacks', 'retired-snacks', active: false);

        // Two children, one switched off: the card must count the live one only.
        $this->makeCategory($food, 'Hyderabadi', 'hyderabadi', parent: $biryani);
        $this->makeCategory($food, 'Old Recipe', 'old-recipe', parent: $biryani, active: false);

        $this->makeCategory($water, 'Twenty Litre Cans', 'twenty-litre-cans');
        $this->makeCategory($hidden, 'Hidden Branch', 'hidden-branch');
    }

    /** A guest reaches the directory, and it is the real component that answers. */
    public function test_a_guest_reaches_the_directory(): void
    {
        $this->assertGuest();

        $response = $this->get(route('customer.categories'))->assertOk();

        $response->assertSeeLivewire(CategoryDirectory::class);
        $response->assertSee('All Categories | ZOONE ONE', false);
        $response->assertSee('name="csrf-token"', false);
    }

    /** Every live vertical becomes a section and a jump chip, in sort order. */
    public function test_each_active_vertical_gets_its_own_section_and_chip(): void
    {
        $html = $this->get(route('customer.categories'))->assertOk()->getContent();

        $this->assertIsString($html);
        $this->assertStringContainsString('id="vertical-product"', $html);
        $this->assertStringContainsString('id="vertical-services"', $html);
        $this->assertStringContainsString('href="#vertical-product"', $html);

        $this->assertTrue(
            mb_strpos($html, 'id="vertical-product"') < mb_strpos($html, 'id="vertical-services"'),
            'Verticals must render in sort_order'
        );

        // Behaviour columns, formatted through Money — never a float.
        $this->assertStringContainsString('Minimum order ₹99.00', $html);
        $this->assertStringContainsString('Repeat deliveries can be scheduled.', $html);
    }

    /** Each card links to the one listing screen by slug, and counts live children. */
    public function test_each_card_links_to_the_listing_and_counts_live_children_only(): void
    {
        $response = $this->get(route('customer.categories'))->assertOk();

        $response->assertSee('Biryani');
        $response->assertSee('Twenty Litre Cans');
        $response->assertSee(route('customer.catalog', ['category' => 'biryani']), false);
        $response->assertSee(route('customer.catalog', ['category' => 'twenty-litre-cans']), false);

        $response->assertSee('1 sub-category');
        $response->assertDontSee('2 sub-categories');
    }

    /** A switched-off vertical or category is absent, not greyed out. */
    public function test_nothing_switched_off_reaches_the_page(): void
    {
        $response = $this->get(route('customer.categories'))->assertOk();

        $response->assertDontSee('id="vertical-both"', false);
        $response->assertDontSee('Hidden Branch');
        $response->assertDontSee('Retired Snacks');
        $response->assertDontSee(route('customer.catalog', ['category' => 'hidden-branch']), false);
    }

    /** The repository, not the view, is what refuses an inactive row. */
    public function test_the_repository_returns_active_verticals_with_active_root_categories_only(): void
    {
        $verticals = app(CatalogRepositoryContract::class)->publicDirectory();

        $this->assertSame(['Product', 'Services'], $verticals->pluck('name')->all());

        $food = $verticals->firstWhere('type', SuperCategoryType::Product);
        $this->assertNotNull($food);
        $this->assertSame(['Biryani'], $food->rootCategories->pluck('name')->all());
        $this->assertSame(1, (int) $food->rootCategories->first()->children_count);
    }

    /** A live typed row with no live root category is not a section on the page. */
    public function test_a_super_category_without_active_root_categories_is_left_out(): void
    {
        SuperCategory::forType(SuperCategoryType::Both)->forceFill(['is_active' => true])->save();
        Category::query()->where('slug', 'hidden-branch')->update(['is_active' => false]);

        $verticals = app(CatalogRepositoryContract::class)->publicDirectory();

        $this->assertSame(['Product', 'Services'], $verticals->pluck('name')->all());
        $this->get(route('customer.categories'))->assertOk()->assertDontSee('id="vertical-both"', false);
    }

    /** Chrome comes from the shell exactly once; the page prints none of its own. */
    public function test_the_page_wears_the_shell_chrome_and_adds_none_of_its_own(): void
    {
        $html = (string) $this->get(route('customer.categories'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<header class="header">'));
        $this->assertSame(1, substr_count($html, '<footer class="footer">'));
        $this->assertSame(1, substr_count($html, '<main'));
        $this->assertSame(1, substr_count($html, 'class="announcement"'));

        // Tokens and chrome are the shell's; the page adds only its own <style>.
        $this->assertStringContainsString('assets/customer/tokens.css', $html);
        $this->assertStringContainsString('assets/customer/chrome.css', $html);
        $this->assertStringNotContainsString('zoone-demo-nav', $html);
        $this->assertStringNotContainsString('CLIENT PRESENTATION DEMO', $html);

        // Design classes the page CSS styles, so the markup cannot silently drift.
        $this->assertStringContainsString('class="category-grid"', $html);
        $this->assertStringContainsString('cat-card tone-0', $html);
    }

    /**
     * The page's own stylesheet declares no token of its own and reintroduces
     * none of the neutrals the shell normalized away. (The rendered page does
     * contain one `:root` — Livewire injects its own progress-bar style — so
     * the page CSS is checked at its source.)
     */
    public function test_the_page_css_declares_no_tokens_and_no_dead_neutrals(): void
    {
        $css = (string) file_get_contents(
            base_path('modules/Customer/Catalog/Views/catalog/categories-styles.blade.php')
        );

        $this->assertStringNotContainsString(':root', $css);
        $this->assertStringNotContainsString('@apply', $css);

        foreach (['#20213b', '#f7f7fb', '#e9e8f0', '#777b91', '#6842c7', '#6541c8'] as $dead) {
            $this->assertStringNotContainsStringIgnoringCase($dead, $css, "{$dead} is a dead per-page value");
        }
    }

    /** An empty catalogue is a sentence and a way out, not a blank page. */
    public function test_an_empty_catalogue_offers_the_store_directory(): void
    {
        Category::query()->update(['is_active' => false]);
        SuperCategory::query()->update(['is_active' => false]);

        $this->get(route('customer.categories'))
            ->assertOk()
            ->assertSee('No categories are published yet.')
            ->assertSee(route('customer.stores'), false);
    }

    /** The component itself only renders; it has no action to call. */
    public function test_the_component_renders_its_own_view(): void
    {
        Livewire::test(CategoryDirectory::class)
            ->assertOk()
            ->assertViewIs('customer::catalog.categories')
            ->assertViewHas('verticals', fn ($verticals): bool => $verticals->count() === 2);
    }

    /** One of the three migration-seeded rows, with the behaviour columns this test reads. */
    private function typedVertical(
        SuperCategoryType $type,
        bool $active,
        int $minOrderPaise = 0,
        bool $subscription = false,
    ): SuperCategory {
        $vertical = SuperCategory::forType($type);

        $vertical->forceFill([
            'is_active' => $active,
            'allows_subscription' => $subscription,
            'min_order_paise' => $minOrderPaise,
        ])->save();

        return $vertical;
    }

    private function makeCategory(
        SuperCategory $vertical,
        string $name,
        string $slug,
        ?Category $parent = null,
        bool $active = true,
    ): Category {
        return Category::query()->create([
            'super_category_id' => $vertical->id,
            'parent_id' => $parent?->id,
            'name' => $name,
            'slug' => $slug,
            'sort_order' => 1,
            'is_active' => $active,
        ]);
    }
}
