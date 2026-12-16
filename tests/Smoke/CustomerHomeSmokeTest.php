<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerStatus;
use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route as Router;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\BuildsAStorefront;
use Tests\TestCase;

/**
 * The storefront landing page at `/`.
 *
 * Driven over HTTP as a guest rather than through Livewire::test(), because
 * the point of this screen is that a visitor with no account reaches it
 * through the real `web` stack. actingAs() would set the guard directly and
 * hide exactly that.
 *
 *   php artisan test --filter=CustomerHomeSmokeTest
 */
final class CustomerHomeSmokeTest extends TestCase
{
    use BuildsASellerStore, BuildsAStorefront, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-home');
        $this->buildStorefrontFixture('smoke-home');

        // The second store really is unapproved, so the exclusions below mean
        // something rather than passing because the row was never created.
        $this->assertSame(SellerStatus::Pending, $this->pendingStore->status);
    }

    /** The page answers a guest, inside the one shell, with one root element. */
    public function test_the_storefront_loads_for_a_guest(): void
    {
        $response = $this->get(route('customer.home'));

        $response->assertOk();
        $response->assertSee('Shop smart.', false);
        $response->assertSee('What are you looking for?');
        $response->assertSee('Popular products');
        $response->assertSee('Popular local stores');

        $html = (string) $response->getContent();

        // One root element from the page (Livewire stamps its wire:* attributes
        // onto it, so `id="home"` is matched rather than the opening tag), and
        // exactly one set of shell chrome around it.
        $this->assertSame(1, substr_count($html, '<main '));
        $this->assertStringContainsString('id="home"', $html);
        $this->assertSame(1, substr_count($html, '<header class="header">'));
        $this->assertSame(1, substr_count($html, '<footer class="footer">'));

        // Demo furniture from the design folder must never ship.
        $response->assertDontSee('zoone-demo-nav');
        $response->assertDontSee('CLIENT PRESENTATION DEMO');
    }

    /**
     * The session really is live on `/` — StartSession and EncryptCookies ran,
     * the thing the /admin routes get wrong. Proven without actingAs().
     */
    public function test_the_home_route_runs_the_real_web_stack_for_a_guest(): void
    {
        $response = $this->get(route('customer.home'));

        $response->assertOk();
        $response->assertCookie((string) config('session.cookie'));
        $response->assertSee('name="csrf-token"', false);

        $route = Router::getRoutes()->getByName('customer.home');

        $this->assertNotNull($route);
        $this->assertContains('web', $route->middleware());
        $this->assertNotContains('customer', $route->middleware(), 'the home page must stay public');
    }

    /** The page's own CSS reaches the shell's <head> through @push('styles'). */
    public function test_the_page_css_is_pushed_into_the_shell_head(): void
    {
        $html = (string) $this->get(route('customer.home'))->getContent();

        $this->assertStringContainsString('.hero-slides{position:relative', $html);
        $this->assertStringContainsString('.storegrid-modern{display:grid', $html);

        $this->assertTrue(
            mb_strpos($html, '.hero-slides{position:relative') < mb_strpos($html, '</head>'),
            'page CSS must be pushed into the shell <head>, not emitted inline'
        );
    }

    /**
     * Only publicly listed rows reach the storefront: a published, in-stock
     * item of an approved store. A draft, and a published item belonging to a
     * store that is not approved, must be absent — not merely unlinked.
     */
    public function test_only_publicly_listed_items_reach_the_storefront(): void
    {
        $listed = $this->makeStorefrontItem($this->store, 'Listed Biryani Pack', publish: true);
        $draft = $this->makeStorefrontItem($this->store, 'Draft Biryani Pack', publish: false);
        $unapproved = $this->makeStorefrontItem($this->pendingStore, 'Pending Store Biryani', publish: true);

        $response = $this->get(route('customer.home'));

        $response->assertOk();
        $response->assertSee('Listed Biryani Pack');
        $response->assertSee(Money::fromRupees('249.00')->format());
        $response->assertSee(route('customer.item', ['id' => $listed->id]), false);

        $response->assertDontSee('Draft Biryani Pack');
        $response->assertDontSee(route('customer.item', ['id' => $draft->id]), false);

        $response->assertDontSee('Pending Store Biryani');
        $response->assertDontSee(route('customer.item', ['id' => $unapproved->id]), false);
    }

    /** An out-of-stock item is published but not on sale, so it is not shown. */
    public function test_an_out_of_stock_item_is_not_shown(): void
    {
        $item = $this->makeStorefrontItem($this->store, 'Sold Out Biryani', publish: true);
        $item->forceFill(['is_in_stock' => false])->save();

        $this->get(route('customer.home'))
            ->assertOk()
            ->assertDontSee('Sold Out Biryani');
    }

    /** Only an approved store is publicly listed, by filter and by link. */
    public function test_only_approved_stores_reach_the_storefront(): void
    {
        $response = $this->get(route('customer.home'));

        $response->assertOk();
        $response->assertSee($this->store->store_name);
        $response->assertSee(route('customer.store', ['id' => $this->store->id]), false);

        $response->assertDontSee($this->pendingStore->store_name);
        $response->assertDontSee(route('customer.store', ['id' => $this->pendingStore->id]), false);
    }

    /** No customer-facing figure from the seller's private record is printed. */
    public function test_the_storefront_leaks_nothing_private_about_a_store(): void
    {
        $this->store->account->forceFill(['gstin' => '27ZOONE0001Z5'])->save();
        $this->store->forceFill(['fssai' => '12345678901234'])->save();

        $this->get(route('customer.home'))
            ->assertOk()
            ->assertDontSee('27ZOONE0001Z5')
            ->assertDontSee('12345678901234')
            ->assertDontSee($this->owner->email);
    }

    /** Category tiles are the active typed rows that hold an active root category. */
    public function test_only_active_verticals_are_offered_as_category_tiles(): void
    {
        Category::query()->create([
            'business_type' => 'food', 'name' => 'Switched Off Branch',
            'slug' => 'switched-off-branch', 'sort_order' => 1, 'is_active' => false,
        ]);

        $response = $this->get(route('customer.home'));

        $response->assertOk();
        // Food holds only a switched-off category and Service none: neither is a tile.
        $this->assertSame(
            [$this->vertical->label()],
            app(CatalogRepositoryContract::class)->activeBusinessTypes()->pluck('name')->all(),
        );
        $response->assertDontSee('Switched Off Branch');
    }

    /** "What are you looking for?" shows category names, linked by super-category type. */
    public function test_category_tiles_show_category_names_with_type_links(): void
    {
        Category::query()->create([
            'business_type' => 'service', 'name' => 'Home Cleaning',
            'slug' => 'home-cleaning', 'sort_order' => 1, 'is_active' => true,
        ]);
        Category::query()->create([
            'business_type' => $this->vertical->value, 'name' => 'Hidden Aisle',
            'slug' => 'hidden-aisle', 'sort_order' => 2, 'is_active' => false,
        ]);
        $productCategory = Category::query()->where('business_type', $this->vertical->value)
            ->where('is_active', true)->whereNull('parent_id')->firstOrFail();

        $this->get(route('customer.home'))->assertOk()
            ->assertSeeInOrder(['What are you looking for?', $productCategory->name, 'Home Cleaning'])
            ->assertSee(route('customer.catalog', ['category' => $productCategory->slug]), false)
            ->assertSee(route('customer.services.category', ['category' => 'home-cleaning']), false)
            ->assertDontSee('Hidden Aisle');
    }

    /** The design's demo content is gone: no fake offers, testimonials or stock photos. */
    public function test_the_storefront_carries_no_demo_content(): void
    {
        $this->get(route('customer.home'))->assertOk()
            ->assertDontSee('Offers around you')
            ->assertDontSee('Good experiences, shared')
            ->assertDontSee('Aditi S.')
            ->assertDontSee('Illustrative')
            ->assertDontSee('images.unsplash.com', false)
            ->assertSee('assets/customer/placeholder.svg', false);
    }

    /** "Services near you" lists real service categories, or says there are none. */
    public function test_the_services_strip_is_real_data_or_an_empty_state(): void
    {
        $this->get(route('customer.home'))->assertOk()
            ->assertSee('No services are listed yet.');

        Category::query()->create([
            'business_type' => 'service', 'name' => 'Plumbing Help',
            'slug' => 'plumbing-help', 'sort_order' => 1, 'is_active' => true,
        ]);

        $this->get(route('customer.home'))->assertOk()
            ->assertSeeInOrder(['Services near you', 'Plumbing Help'])
            ->assertSee(route('customer.services.category', ['category' => 'plumbing-help']), false)
            ->assertDontSee('No services are listed yet.');
    }

    /**
     * Tokens live in exactly one file. A page may consume var(--…) but must
     * never declare a :root block, and must never bring back one of the
     * drifted neutrals the foundation normalised away.
     */
    public function test_the_page_declares_no_tokens_and_revives_no_dead_neutral(): void
    {
        $dead = [
            '#24283c', '#202644', '#202642', '#242947', '#20243a', '#202747',
            '#20213b', '#17152d', '#23273b', '#22263b', '#202544', '#1d2440',
            '#1b2344', '#f7f7fb', '#f7f8fc', '#f5f6fa', '#f5f6fb',
            '#6541c8', '#6241c7', '#ff8a42', '#ff8848',
        ];

        foreach ($this->pageFiles() as $file) {
            $css = mb_strtolower((string) file_get_contents($file));
            $name = basename($file);

            $this->assertStringNotContainsString(':root', $css, "{$name} must not declare tokens");

            foreach ($dead as $hex) {
                $this->assertStringNotContainsString($hex, $css, "{$name} revives dead value {$hex}");
            }
        }
    }

    /** Nothing on the page is a dead link or a hand-written URL. */
    public function test_the_storefront_has_no_dead_links(): void
    {
        $response = $this->get(route('customer.home'));

        $response->assertOk();
        $response->assertDontSee('href="#"', false);

        foreach (['customer.categories', 'customer.stores'] as $name) {
            $response->assertSee(route($name), false);
        }
    }

    /** @return list<string> */
    private function pageFiles(): array
    {
        $files = glob(base_path('modules/Customer/Home/Views/home/*.blade.php'));

        $this->assertIsArray($files);
        $this->assertGreaterThanOrEqual(9, count((array) $files));

        return array_values((array) $files);
    }

    /** Food is a product here; a service has its own section. */
    public function test_popular_products_leaves_services_out(): void
    {
        $this->makeStorefrontItem($this->store, 'Listed Biryani Pack', publish: true);
        $this->makeStorefrontItem($this->store, 'Pipe repair visit', publish: true)->update(['kind' => 'service']);

        $this->get(route('customer.home'))->assertOk()->assertSee('Listed Biryani Pack')->assertDontSee('Pipe repair visit');
    }
}
