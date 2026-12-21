<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Models\Item;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Customer\Search\Livewire\SearchResults;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The header search box and `/search`, for products, food and stores.
 * Services have their own fixture: CustomerSearchServiceSmokeTest.
 *
 *   php artisan test --filter=CustomerSearch
 */
final class CustomerSearchSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('search');
        $this->item = $this->makePublishedItem('Copper Kettle');
    }

    public function test_the_home_page_header_form_points_at_the_search(): void
    {
        $html = (string) $this->get(route('customer.home'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<form class="search" method="get" action="'.preg_quote(route('customer.search'), '#').'"#', $html);
        $this->assertMatchesRegularExpression('#<input id="searchInput" type="search" name="q" value=""#', $html);
        $this->assertStringContainsString('<button type="submit" class="btn primary"', $html);
        $this->assertStringNotContainsString('Search is not connected yet', $html);
    }

    public function test_a_guest_finds_a_product_and_the_box_keeps_the_term(): void
    {
        $this->search('  kettle ')
            ->assertOk()
            ->assertSeeText('Copper Kettle')
            ->assertSee($this->item->publicUrl(), false)
            ->assertSee('name="q" value="kettle"', false);

        $this->actingAs($this->customer)->search('kettle', 'product')
            ->assertSeeText('Copper Kettle')
            ->assertSee('<option value="product" selected>', false);
    }

    public function test_another_screens_own_q_filter_does_not_fill_the_header_box(): void
    {
        $this->get(route('customer.stores', ['q' => 'kettle']))
            ->assertOk()
            ->assertSee('name="q" value=""', false);
    }

    public function test_food_is_its_own_group(): void
    {
        $this->search('kettle', 'food')->assertDontSeeText('Copper Kettle');

        $this->marketplaceCategory->update(['business_type' => BusinessType::Food->value]);

        $this->search('kettle', 'food')->assertSeeText('Copper Kettle');
        $this->search('kettle', 'product')->assertDontSeeText('Copper Kettle');
    }

    public function test_items_match_on_category_and_store_name_and_name_matches_come_first(): void
    {
        $this->makePublishedItem('Aloo Wrap');
        $this->makePublishedItem('Veg Biryani');

        $this->search('biryani', 'product')->assertSeeInOrder(['Veg Biryani', 'Aloo Wrap', 'Copper Kettle']);
        $this->search('marketplace prod', 'product')->assertSeeText('Copper Kettle');
        $this->search('smoke kitch', 'product')->assertSeeText('Copper Kettle');
    }

    public function test_stores_match_on_name_and_category_and_link_to_their_page(): void
    {
        foreach (['Smoke Kitchen', 'Marketplace product'] as $term) {
            $this->search($term, 'store')
                ->assertSeeText('Smoke Kitchen')
                ->assertSee(route('customer.store', ['id' => $this->store->id]), false);
        }
    }

    public function test_unavailable_items_are_left_out(): void
    {
        $this->makePublishedItem('Kettle Sold Out')->forceFill(['is_in_stock' => false])->save();
        $this->makePublishedItem('Kettle Withdrawn')->forceFill(['is_stock_blocked' => true])->save();
        $this->makePublishedItem('Kettle Draft')->forceFill(['status' => 'draft'])->save();

        $this->search('kettle')
            ->assertSeeText('Copper Kettle')
            ->assertDontSeeText('Kettle Sold Out')
            ->assertDontSeeText('Kettle Withdrawn')
            ->assertDontSeeText('Kettle Draft');
    }

    public function test_an_unpublished_store_hides_itself_and_its_items(): void
    {
        $this->store->forceFill(['is_published' => false])->save();

        $this->search('kettle')->assertDontSeeText('Copper Kettle');
        $this->search('smoke')->assertSeeText('Nothing matches')->assertDontSee(route('customer.store', ['id' => $this->store->id]), false);
    }

    public function test_an_unapproved_store_is_left_out(): void
    {
        $rival = $this->makeRivalStore('search');
        $this->makeRivalItem($rival, 'Rival Kettle');

        $this->search('rival')->assertDontSeeText('Rival Kettle')->assertDontSeeText('Rival Kitchen');
    }

    public function test_the_chosen_location_narrows_items_and_stores(): void
    {
        $this->seed(PincodeSeeder::class);

        $this->withSession([CustomerLocation::SESSION_KEY => '411001'])->search('kettle')->assertSeeText('Copper Kettle');

        $this->withSession([CustomerLocation::SESSION_KEY => '110001'])->search('kettle')
            ->assertDontSeeText('Copper Kettle')
            ->assertSeeText('Only stores that reach pincode 110001 are searched');
        $this->withSession([CustomerLocation::SESSION_KEY => '110001'])->search('smoke', 'store')
            ->assertDontSeeText('Smoke Kitchen');
    }

    public function test_wildcards_quotes_and_scripts_are_plain_text(): void
    {
        foreach (['%%', '__', '\\\\', "' OR 1=1 --", '"; DROP TABLE items'] as $term) {
            $this->search($term)->assertOk()->assertDontSeeText('Copper Kettle')->assertSeeText('Nothing matches');
        }

        $this->search('"><script>alert(1)</script>')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_malformed_query_strings_are_treated_as_nothing_typed(): void
    {
        $this->get('/search?q[]=kettle&in[]=store')->assertOk()->assertSeeText('Type at least 2 characters');
        $this->get('/search?q=%FF%FE')->assertOk();
        $this->get('/search?q=kettle&in=nonsense')->assertOk()->assertSeeText('Copper Kettle');
        $this->search(str_repeat('a', 5000))->assertOk()->assertSee('value="'.str_repeat('a', 80).'"', false);
    }

    public function test_an_empty_or_one_letter_term_asks_for_more(): void
    {
        foreach (['', '   ', 'k'] as $term) {
            $this->search($term)->assertOk()
                ->assertSeeText('Type at least 2 characters')
                ->assertDontSeeText('Copper Kettle');
        }
    }

    public function test_no_match_says_so(): void
    {
        $this->search('zzzz', 'food')->assertOk()->assertSeeText('Nothing matches “zzzz” in Food.');
    }

    public function test_all_shows_four_of_a_group_and_links_to_the_rest(): void
    {
        $this->makeKettles(5);

        $this->search('kettle')
            ->assertSeeText('Showing 4 of 6')
            ->assertSee(e(route('customer.search', ['q' => 'kettle', 'in' => 'product'])), false);
    }

    public function test_paging_is_server_side_and_keeps_the_term(): void
    {
        $this->makeKettles(13);

        $this->get(route('customer.search', ['q' => 'kettle', 'in' => 'product', 'page' => 2]))
            ->assertSeeText('Showing 2 of 14')
            ->assertSeeText('Kettle 13')
            ->assertDontSeeText('Kettle 01')
            ->assertSee('name="q" value="kettle"', false);

        Livewire::withQueryParams(['q' => 'kettle', 'in' => 'product'])->test(SearchResults::class)
            ->assertSee('Kettle 01')
            ->call('nextPage')
            ->assertSet('term', 'kettle')
            ->assertSee('Kettle 13')
            ->assertDontSee('Kettle 01');
    }

    public function test_more_results_do_not_cost_more_queries(): void
    {
        $this->makeKettles(2);
        $this->queriesFor('kettle'); // warms the settings cache
        $few = $this->queriesFor('kettle');
        $this->makeKettles(8, 'More');

        $this->assertSame($few, $this->queriesFor('kettle'));
    }

    public function test_add_to_cart_works_and_a_guest_returns_to_the_search(): void
    {
        $page = Livewire::withQueryParams(['q' => 'kettle'])->test(SearchResults::class);
        $page->call('addToCart', $this->item->id)->assertRedirect(route('customer.login'));
        $this->assertSame(route('customer.search', ['q' => 'kettle']), app(ReturnAfterSignIn::class)->take());

        $this->actingAs($this->customer);
        $page->call('addToCart', $this->item->id)->assertDispatched('catalog-notice');
        $this->assertSame(1, app(CartRepositoryContract::class)->unitsForCustomer((int) $this->customer->id));
    }

    private function search(string $term, string $group = ''): TestResponse
    {
        return $this->get(route('customer.search', ['q' => $term, 'in' => $group]));
    }

    private function makeKettles(int $count, string $prefix = ''): void
    {
        foreach (range(1, $count) as $n) {
            $this->makePublishedItem(trim($prefix.' Kettle '.str_pad((string) $n, 2, '0', STR_PAD_LEFT)));
        }
    }

    private function queriesFor(string $term): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->search($term, 'product')->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
