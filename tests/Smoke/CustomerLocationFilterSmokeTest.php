<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Seller;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Shell\Livewire\LocationPicker;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The storefront's location filter, end to end.
 *
 * What is worth proving here is not that a Haversine sum is right — it is that
 * one session value reaches every public listing. Before this, `/`, `/stores`
 * and `/c/{category}` listed every approved store in the country, and a
 * customer first learned a shop could not reach them at checkout, where
 * PlaceOrderAction refused the order.
 *
 * So the tests drive the real header picker and then read the real screens
 * through the HTTP stack, with the pincode in a real session. A repository
 * unit test could not catch a screen that simply forgot to pass it.
 *
 * The fixture's store sits at 411001 (Pune) with a 5 km zone. From the seeded
 * centroids, 411001 is ~0 km away and 110001 (New Delhi) is ~1,170 km, so one
 * must see it and the other must not.
 *
 *   php artisan test --filter=CustomerLocationFilterSmokeTest
 */
final class CustomerLocationFilterSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    /** Inside the store's 5 km zone. */
    private const NEAR = '411001';

    /** 1,170 km away — nothing in the fixture can reach it. */
    private const FAR = '110001';

    /** Valid by the regex, deliberately absent from the centroid table. */
    private const UNKNOWN = '411099';

    private Seller $pending;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('location');

        // Through the real seeder, so the centroids the whole feature depends
        // on are the ones development uses, not a parallel set of test rows.
        $this->seed(PincodeSeeder::class);

        $this->makePublishedItem('Chicken Biryani');

        // Left at the status Seller::create() gives it, so the filter can be
        // shown never to widen the public set.
        $this->pending = $this->makeRivalStore('location');
    }

    /* ------------------------------------------------- the header picker */

    public function test_the_picker_renders_for_a_guest_on_every_screen(): void
    {
        foreach ([route('customer.home'), route('customer.stores')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSeeText('YOUR LOCATION')
                ->assertSeeText('Select location');
        }
    }

    public function test_the_picker_stores_a_valid_pincode_in_the_session(): void
    {
        Livewire::test(LocationPicker::class)
            ->set('pincode', self::NEAR)
            ->call('apply')
            ->assertHasNoErrors();

        $this->assertSame(self::NEAR, session(CustomerLocation::SESSION_KEY));
    }

    public function test_the_picker_refuses_a_pincode_that_is_not_six_digits(): void
    {
        Livewire::test(LocationPicker::class)
            ->set('pincode', '41100')
            ->call('apply')
            ->assertHasErrors(['pincode'])
            // The CLAUDE.md rule: the first invalid field is named, so
            // chrome.js can scroll to it and highlight it.
            ->assertDispatched('crud-focus-invalid', field: 'pincode');

        $this->assertNull(session(CustomerLocation::SESSION_KEY));
    }

    public function test_the_picker_refuses_a_pincode_starting_with_zero(): void
    {
        Livewire::test(LocationPicker::class)
            ->set('pincode', '011001')
            ->call('apply')
            ->assertHasErrors(['pincode']);

        $this->assertNull(session(CustomerLocation::SESSION_KEY));
    }

    public function test_the_picker_shows_the_chosen_place_and_can_clear_it(): void
    {
        $component = Livewire::test(LocationPicker::class)
            ->set('pincode', self::NEAR)
            ->call('apply');

        // The label is the centroid's city and state, not the digits.
        $component->assertSee('Pune, Maharashtra');

        $component->call('clear');

        // Cleared to an empty choice, so a default address cannot creep back.
        $this->assertSame('', session(CustomerLocation::SESSION_KEY));
        $this->assertNull(app(CustomerLocation::class)->pincode());
    }

    public function test_the_picker_suggests_only_once_there_is_enough_typed(): void
    {
        Livewire::test(LocationPicker::class)
            ->call('toggle')
            ->set('pincode', '41')
            ->assertDontSee('Pimpri-Chinchwad')
            ->set('pincode', '4110')
            ->assertSee('Pimpri-Chinchwad');
    }

    public function test_a_like_wildcard_typed_into_the_picker_matches_nothing(): void
    {
        // `%%%` would otherwise match every row and the picker would offer a
        // list that has nothing to do with what was typed.
        Livewire::test(LocationPicker::class)
            ->call('toggle')
            ->set('pincode', '%%%')
            ->assertDontSee('Pimpri-Chinchwad')
            ->assertDontSee('New Delhi');
    }

    /* ------------------------------------------------- the three listings */

    public function test_the_home_page_hides_a_store_that_cannot_reach_the_customer(): void
    {
        $this->withSession([CustomerLocation::SESSION_KEY => self::NEAR])
            ->get(route('customer.home'))
            ->assertOk()
            ->assertSeeText($this->store->store_name);

        $this->withSession([CustomerLocation::SESSION_KEY => self::FAR])
            ->get(route('customer.home'))
            ->assertOk()
            ->assertDontSeeText($this->store->store_name)
            // And it says why, rather than "no stores are trading just yet".
            ->assertSeeText('No stores deliver to pincode '.self::FAR);
    }

    public function test_the_home_page_hides_the_products_of_an_unreachable_store(): void
    {
        $this->withSession([CustomerLocation::SESSION_KEY => self::NEAR])
            ->get(route('customer.home'))
            ->assertOk()
            ->assertSeeText('Chicken Biryani');

        $this->withSession([CustomerLocation::SESSION_KEY => self::FAR])
            ->get(route('customer.home'))
            ->assertOk()
            ->assertDontSeeText('Chicken Biryani')
            ->assertSeeText('No products reach pincode '.self::FAR);
    }

    public function test_the_store_directory_filters_on_the_session_location(): void
    {
        $this->withSession([CustomerLocation::SESSION_KEY => self::NEAR])
            ->get(route('customer.stores'))
            ->assertOk()
            ->assertSeeText($this->store->store_name);

        $this->withSession([CustomerLocation::SESSION_KEY => self::FAR])
            ->get(route('customer.stores'))
            ->assertOk()
            ->assertDontSeeText($this->store->store_name)
            ->assertSeeText('No stores deliver to pincode '.self::FAR);
    }

    public function test_the_category_listing_filters_on_the_session_location(): void
    {
        $url = route('customer.catalog', ['category' => $this->category->slug]);

        $this->withSession([CustomerLocation::SESSION_KEY => self::NEAR])
            ->get($url)
            ->assertOk()
            ->assertSeeText('Chicken Biryani');

        $this->withSession([CustomerLocation::SESSION_KEY => self::FAR])
            ->get($url)
            ->assertOk()
            ->assertDontSeeText('Chicken Biryani')
            ->assertSeeText('reach pincode '.self::FAR);
    }

    public function test_no_location_leaves_every_listing_unfiltered(): void
    {
        // The point of the null case: a visitor who has not chosen yet must
        // see the storefront, not an empty one.
        $this->get(route('customer.stores'))
            ->assertOk()
            ->assertSeeText($this->store->store_name);

        $this->get(route('customer.home'))
            ->assertOk()
            ->assertSeeText('Chicken Biryani');
    }

    public function test_a_tampered_session_value_is_ignored_rather_than_queried(): void
    {
        // This value reaches a where clause, so an edited session must not
        // reach the database at all — it is treated as "no location".
        $this->withSession([CustomerLocation::SESSION_KEY => "411001' OR 1=1 --"])
            ->get(route('customer.stores'))
            ->assertOk()
            ->assertSeeText($this->store->store_name);
    }

    /* ------------------------------------------------- the two fallbacks */

    public function test_an_unknown_pincode_falls_back_to_an_exact_store_match(): void
    {
        $checker = app(ServiceabilityChecker::class);

        // Not in the centroid table, so nothing can be measured. The smallest
        // provable area is the store's own pincode.
        $this->assertFalse($checker->coversPincode($this->store, self::UNKNOWN));

        $this->store->update(['pincode' => self::UNKNOWN]);

        $this->assertTrue($checker->coversPincode($this->store->refresh(), self::UNKNOWN));
    }

    public function test_the_listings_agree_with_the_checkout_rule(): void
    {
        // The whole reason the filter exists: a store the listing shows must be
        // one checkout would accept, and one it hides must be one checkout
        // would refuse. Both answers come from ServiceabilityChecker.
        $checker = app(ServiceabilityChecker::class);
        $serving = app(ServingStoreRepositoryContract::class);

        $this->assertTrue($checker->coversPincode($this->store, self::NEAR));
        $this->assertContains((int) $this->store->id, $serving->idsServingPincode(self::NEAR));

        $this->assertFalse($checker->coversPincode($this->store, self::FAR));
        $this->assertNotContains((int) $this->store->id, $serving->idsServingPincode(self::FAR));
    }

    public function test_an_unapproved_store_is_never_served_by_the_filter(): void
    {
        // The location filter must narrow the public set, never widen it.
        $this->assertNotContains(
            (int) $this->pending->id,
            app(ServingStoreRepositoryContract::class)->idsServingPincode(self::NEAR),
        );
    }

    public function test_the_item_query_narrows_to_stores_that_reach_the_pincode(): void
    {
        $items = app(ItemRepositoryContract::class);

        $this->assertCount(1, $items->latestPubliclyListed(4, self::NEAR));
        $this->assertCount(0, $items->latestPubliclyListed(4, self::FAR));

        // Null is not "nowhere": it means do not filter.
        $this->assertCount(1, $items->latestPubliclyListed(4, null));
    }
}
