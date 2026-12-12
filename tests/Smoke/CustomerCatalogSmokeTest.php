<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\ToggleStockAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Models\Item;
use App\Repositories\Contracts\CartRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemListing;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\ListsAPublicCatalog;
use Tests\TestCase;

/**
 * `/c/{category}` — the public category listing.
 *
 * What it proves: a guest can browse it over real HTTP (session and all, not
 * just actingAs), only publicly-listed rows appear, pagination and sorting
 * happen in the database rather than in PHP, the price band validates per
 * field with its own message, and add-to-cart sends a quantity and nothing
 * else.
 *
 *   php artisan test --filter=CustomerCatalogSmokeTest
 */
final class CustomerCatalogSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use ListsAPublicCatalog;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('catalog');

        $this->item = $this->makePublishedItem('Biryani Family Pack', '200');
    }

    /** A guest reaches it over HTTP, which also exercises the web middleware. */
    public function test_a_guest_can_browse_the_category_over_http(): void
    {
        $response = $this->get(route('customer.catalog', ['category' => 'biryani']));

        $response->assertOk();
        $response->assertSee('Explore Biryani');
        $response->assertSee('Biryani Family Pack');
        $response->assertSee('Smoke Kitchen');
        // Formatted once, by App\Support\Money.
        $response->assertSee('₹200.00');
    }

    /** The page is the shell's, not its own: no second header or footer. */
    public function test_the_page_renders_inside_the_shell_once(): void
    {
        $html = $this->get(route('customer.catalog', ['category' => 'biryani']))->getContent();

        // Livewire stamps its own attributes onto the root element, so the id
        // is matched rather than the whole opening tag.
        $this->assertSame(1, substr_count($html, 'id="catalog-listing"'));
        $this->assertSame(1, substr_count($html, '<header class="header"'));
        $this->assertSame(1, substr_count($html, '<footer class="footer"'));
    }

    /**
     * The page's CSS goes into the shell's @stack('styles') in <head>, and it
     * defines no token of its own — tokens.css is the only `:root` block on the
     * storefront.
     */
    public function test_the_page_css_is_pushed_into_the_shell_head(): void
    {
        $html = $this->get(route('customer.catalog', ['category' => 'biryani']))->getContent();

        $css = strpos($html, '.listing-layout{');
        $this->assertNotFalse($css, 'the page CSS never rendered');
        $this->assertLessThan(strpos($html, 'id="catalog-listing"'), $css, 'page CSS is not in <head>');
        $this->assertLessThan(strpos($html, '</head>'), $css, 'page CSS is not in <head>');

        $block = substr($html, (int) strpos($html, '<style>'));
        $block = substr($block, 0, (int) strpos($block, '</style>'));

        $this->assertStringContainsString('.product-grid{', $block);
        $this->assertStringNotContainsString(':root', $block, 'a page must not declare design tokens');
        $this->assertStringNotContainsString('@apply', $block, 'the storefront is not Tailwind');
    }

    public function test_an_unknown_or_switched_off_category_is_a_404(): void
    {
        $this->get('/c/not-a-category')->assertNotFound();

        $this->category->update(['is_active' => false]);

        $this->get(route('customer.catalog', ['category' => 'biryani']))->assertNotFound();
    }

    /**
     * The listing shows what a customer may see and nothing else: a draft, a
     * row the seller marked out of stock, a row admin withdrew, and an
     * approved-looking item in a store that has not been approved.
     */
    public function test_only_publicly_listed_rows_appear(): void
    {
        $draft = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id,
            'category_id' => $this->category->id,
            'name' => 'Draft Thali',
            'unit_label' => '1 plate',
            'price_rupees' => '120',
        ]));

        $soldOut = $this->makePublishedItem('Sold Out Thali', '130');
        app(ToggleStockAction::class)->handle($soldOut, false);

        $withdrawn = $this->makePublishedItem('Withdrawn Thali', '140');
        $withdrawn->forceFill(['is_stock_blocked' => true])->save();

        // Published row, pending store: the store filter is what keeps it out.
        $rivalItem = $this->makeRivalItem($this->makeRivalStore('catalog'), 'Pending Store Thali');

        $names = $this->listedNames();

        $this->assertContains('Biryani Family Pack', $names);
        $this->assertNotContains($draft->name, $names);
        $this->assertNotContains($soldOut->name, $names);
        $this->assertNotContains($withdrawn->name, $names);
        $this->assertNotContains($rivalItem->name, $names);
    }

    /** Twelve a page, from the database — not a sliced collection. */
    public function test_pagination_is_server_side(): void
    {
        for ($i = 1; $i <= 14; $i++) {
            $this->makePublishedItem("Paged Pack {$i}", (string) (100 + $i));
        }

        $component = Livewire::test(ItemListing::class, ['category' => 'biryani']);
        $page = $component->viewData('items');

        $this->assertSame(15, $page->total());
        $this->assertSame(12, $page->count());
        $this->assertSame(12, $page->perPage());

        $second = $component->call('gotoPage', 2)->viewData('items');

        $this->assertSame(3, $second->count());
        $this->assertSame(2, $second->currentPage());
    }

    public function test_sorting_is_whitelisted_and_runs_in_the_database(): void
    {
        $this->makePublishedItem('Cheap Pack', '50');
        $this->makePublishedItem('Pricey Pack', '900');

        $cheapestFirst = Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->set('sort', 'price-asc')
            ->viewData('items');

        $this->assertSame('Cheap Pack', $cheapestFirst->first()['name']);

        $dearestFirst = Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->set('sort', 'price-desc')
            ->viewData('items');

        $this->assertSame('Pricey Pack', $dearestFirst->first()['name']);

        // A hand-edited sort key must not reach orderBy(); it falls back.
        $tampered = Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->set('sort', 'price_paise desc; drop table items')
            ->assertOk()
            ->viewData('items');

        $this->assertSame(3, $tampered->total());
    }

    public function test_the_price_band_narrows_the_list_in_paise(): void
    {
        $this->makePublishedItem('Cheap Pack', '50');
        $this->makePublishedItem('Pricey Pack', '900');

        $names = Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->set('minPrice', '100')
            ->set('maxPrice', '500')
            ->call('applyFilters')
            ->assertHasNoErrors()
            ->viewData('items')
            ->pluck('name')
            ->all();

        $this->assertSame(['Biryani Family Pack'], $names);
    }

    /** Per field, with that field's own message, and the first one focused. */
    public function test_a_bad_price_band_fails_per_field_with_its_own_message(): void
    {
        Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->set('minPrice', 'cheap please')
            ->call('applyFilters')
            ->assertHasErrors(['minPrice' => 'numeric'])
            ->assertDispatched('crud-focus-invalid', field: 'minPrice');

        Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->set('minPrice', '500')
            ->set('maxPrice', '100')
            ->call('applyFilters')
            ->assertHasErrors(['maxPrice' => 'gte'])
            ->assertDispatched('crud-focus-invalid', field: 'maxPrice');
    }

    /**
     * Two levels (rule 11): the marketplace category lists Biryani and the new
     * Hyderabadi subcategory. A sub-category narrows the branch, the whole category includes it, and an
     * id that is not one of this category's children is dropped rather than
     * queried — so a hand-edited payload cannot list another vertical here.
     */
    public function test_the_sub_category_filter_stays_inside_this_branch(): void
    {
        $child = $this->makeSubCategory('Hyderabadi', 'hyderabadi');
        $inChild = $this->makePublishedItemIn($child, 'Hyderabadi Dum', '300');

        $all = Livewire::test(ItemListing::class, ['category' => $this->marketplaceCategory->slug]);
        $this->assertSame(2, $all->viewData('items')->total());

        $narrowed = $all->set('subs', [$child->id])->viewData('items');
        $this->assertSame([$inChild->name], $narrowed->pluck('name')->all());

        // The strip drives the same state, and "All" clears it again.
        $chips = Livewire::test(ItemListing::class, ['category' => $this->marketplaceCategory->slug]);
        $this->assertSame(1, $chips->call('selectSub', $child->id)->viewData('items')->total());
        $this->assertSame(2, $chips->call('selectSub')->viewData('items')->total());

        // A foreign id is sanitised away, leaving the whole category.
        $foreign = Livewire::test(ItemListing::class, ['category' => $this->marketplaceCategory->slug])
            ->set('subs', [$this->marketplaceCategory->id + 9999])
            ->viewData('items');

        $this->assertSame(2, $foreign->total());
    }

    public function test_a_guest_adding_to_the_basket_is_sent_to_sign_in(): void
    {
        Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->call('addToCart', $this->item->id)
            ->assertRedirect(route('customer.login'));

        $this->assertSame(0, app(CartRepositoryContract::class)->unitsForCustomer((int) $this->customer->id));
    }

    /** Quantity only crosses the boundary; the price comes from the catalog. */
    public function test_a_customer_adds_one_unit_at_the_catalog_price(): void
    {
        $this->actingAs($this->customer);

        Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->call('addToCart', $this->item->id)
            ->assertDispatched('catalog-notice');

        $carts = app(CartRepositoryContract::class);
        $cart = $carts->findForStore((int) $this->customer->id, (int) $this->store->id);

        $this->assertNotNull($cart);
        $this->assertSame(1, (int) $cart->lines->first()->quantity);
        $this->assertSame(20000, (int) $cart->lines->first()->item->price_paise);
    }

    /** A row the listing would never show cannot be added through its own id. */
    public function test_a_customer_cannot_add_a_row_the_listing_hides(): void
    {
        $this->actingAs($this->customer);

        $withdrawn = $this->makePublishedItem('Withdrawn Thali', '140');
        $withdrawn->forceFill(['is_stock_blocked' => true])->save();

        Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->call('addToCart', $withdrawn->id)
            ->assertDispatched('catalog-notice');

        $this->assertSame(0, app(CartRepositoryContract::class)->unitsForCustomer((int) $this->customer->id));
    }

    /** Points 56–57: one price display — original struck through and % OFF only for a genuine discount. */
    public function test_cards_show_the_common_price_display(): void
    {
        $deal = $this->makePublishedItemIn($this->category, 'Deal pack', '150');
        $deal->forceFill(['compare_at_price_paise' => 20000])->save();
        $same = $this->makePublishedItemIn($this->category, 'Same price pack', '90');
        $same->forceFill(['compare_at_price_paise' => 9000])->save();

        $html = Livewire::test(ItemListing::class, ['category' => 'biryani'])->html();

        $this->assertStringContainsString('<span class="ptag-was">₹200.00</span>', $html);
        $this->assertStringContainsString('<span class="ptag-off">25% OFF</span>', $html);
        // Equal prices: only the selling price, never a 0% discount or a struck-through twin.
        $this->assertStringNotContainsString('0% OFF', $html);
        $this->assertStringNotContainsString('<span class="ptag-was">₹90.00</span>', $html);
    }

    /** Point 57: a quotation service shows Request Quote, a starting price shows From, both get a booking action. */
    public function test_service_prices_follow_their_pricing_type(): void
    {
        $service = $this->makePublishedItemIn($this->category, 'Sofa cleaning', '499');
        $service->forceFill(['kind' => \App\Enums\ItemKind::Service->value, 'price_type' => 'quotation'])->save();
        $this->assertSame('Request Quote', \App\Support\PriceTag::for($service->refresh())->text());

        $service->forceFill(['price_type' => 'starting_from', 'compare_at_price_paise' => 99900])->save();
        $tag = \App\Support\PriceTag::for($service->refresh());
        $this->assertSame('From ₹499.00', $tag->text());
        $this->assertNull($tag->original, 'A starting price is never shown as a discount.');

        $service->forceFill(['price_type' => 'fixed'])->save();
        $tag = \App\Support\PriceTag::for($service->refresh());
        $this->assertSame(50, $tag->percentOff);
    }
}
