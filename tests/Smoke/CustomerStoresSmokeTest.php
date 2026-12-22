<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\ApproveSellerAction;
use App\Enums\DeliveryType;
use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Store\Livewire\StoreDirectory;
use Modules\Customer\Store\Livewire\StoreProfile;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The two public store screens: `/stores` and `/stores/{id}`.
 *
 * The screens are driven through the HTTP stack, not only through
 * Livewire::test(), because the thing most worth proving is the status filter:
 * a store that is not APPROVED must be invisible to a guest in the list and a
 * 404 by id, and a suspended store must stop being readable the moment its
 * status changes — not at the next deploy.
 *
 *   php artisan test --filter=CustomerStoresSmokeTest
 */
final class CustomerStoresSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Seller $pending;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('stores');

        // A second store, left at the status Seller::create() gives it.
        $this->pending = $this->makeRivalStore('stores');
    }

    public function test_the_directory_renders_for_a_guest(): void
    {
        $this->get(route('customer.stores'))
            ->assertOk()
            ->assertSeeText('Local Stores')
            ->assertSeeText($this->store->store_name)
            ->assertSeeText('Minimum order');
    }

    public function test_the_directory_lists_approved_stores_only(): void
    {
        $this->assertSame(SellerStatus::Pending, $this->pending->status);

        $this->get(route('customer.stores'))
            ->assertOk()
            ->assertSeeText($this->store->store_name)
            ->assertDontSeeText($this->pending->store_name);
    }

    public function test_the_directory_paginates_on_the_server(): void
    {
        $this->approveManyStores(StoreDirectory::PER_PAGE + 3);

        $page = app(SellerRepositoryContract::class)
            ->publiclyListedQuery()
            ->paginate(StoreDirectory::PER_PAGE);

        $this->assertSame(StoreDirectory::PER_PAGE + 4, $page->total());
        $this->assertCount(StoreDirectory::PER_PAGE, $page->items());
        $this->assertTrue($page->hasMorePages());
    }

    public function test_the_search_filters_by_name_city_and_pincode(): void
    {
        Livewire::test(StoreDirectory::class)
            ->set('search', 'Smoke Kitchen')
            ->assertSeeText($this->store->store_name)
            ->set('search', 'Nowhere At All')
            ->assertDontSeeText($this->store->store_name)
            ->set('search', '411001')
            ->assertSeeText($this->store->store_name);
    }

    public function test_an_overlong_search_is_refused_with_its_own_message(): void
    {
        Livewire::test(StoreDirectory::class)
            ->set('search', str_repeat('a', 81))
            ->assertHasErrors(['search' => 'max'])
            ->assertSeeText('Keep the search under 80 characters.')
            ->assertDispatched('crud-focus-invalid');
    }

    public function test_a_crafted_sort_key_cannot_reach_the_query(): void
    {
        // The repository whitelists the key, so a column name falls back to
        // the default order instead of being interpolated into SQL.
        $ordered = app(SellerRepositoryContract::class)
            ->publiclyListedQuery([], 'delivery_fee_paise desc; drop table sellers')
            ->get();

        $this->assertCount(1, $ordered);
        $this->assertSame($this->store->store_name, $ordered->first()->store_name);
    }

    public function test_the_fulfilment_filter_follows_the_delivery_type_enum(): void
    {
        $sellers = app(SellerRepositoryContract::class);

        // The fixture store delivers and does not offer pickup.
        $this->assertCount(1, $sellers->publiclyListedQuery(['fulfilment' => 'delivery'])->get());
        $this->assertCount(0, $sellers->publiclyListedQuery(['fulfilment' => 'pickup'])->get());

        $this->store->update(['delivery_type' => DeliveryType::Both->value]);

        $this->assertCount(1, $sellers->publiclyListedQuery(['fulfilment' => 'pickup'])->get());
    }

    public function test_the_profile_renders_the_store_and_its_shelf(): void
    {
        $item = $this->makePublishedItem('Family pack', '200');

        $this->get(route('customer.store', ['id' => $this->store->id]))
            ->assertOk()
            ->assertSeeText($this->store->store_name)
            ->assertSeeText($item->name)
            // Money comes from App\Support\Money, in paise, formatted once.
            ->assertSeeText($item->price()->format())
            ->assertSeeText('VERIFIED BY ZOONE ONE');
    }

    public function test_the_profile_never_shows_a_licence_number_or_commission(): void
    {
        $this->store->account->forceFill(['gstin' => '27AAAAA0000A1Z5'])->save();
        $this->store->forceFill(['fssai' => '12345678901234'])->save();

        $response = $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk();

        $response->assertDontSee('27AAAAA0000A1Z5');
        $response->assertDontSee('12345678901234');
        $response->assertDontSeeText('Commission');
        $response->assertDontSeeText('Payout');
    }

    public function test_the_profile_shelf_shows_only_items_a_customer_may_buy(): void
    {
        $onSale = $this->makePublishedItem('On the shelf', '150');
        $soldOut = $this->makePublishedItem('Sold out', '150');
        $soldOut->update(['is_in_stock' => false]);

        $this->get(route('customer.store', ['id' => $this->store->id]))
            ->assertOk()
            ->assertSeeText($onSale->name)
            ->assertDontSeeText($soldOut->name);
    }

    public function test_an_unapproved_store_id_is_a_404_and_not_a_record(): void
    {
        $this->get(route('customer.store', ['id' => $this->pending->id]))
            ->assertNotFound()
            ->assertDontSee($this->pending->store_name);
    }

    public function test_a_store_id_that_does_not_exist_is_a_404(): void
    {
        $this->get(route('customer.store', ['id' => 999999]))->assertNotFound();
    }

    public function test_a_suspended_store_stops_being_readable_on_the_next_render(): void
    {
        $screen = Livewire::test(StoreProfile::class, ['id' => $this->store->id])
            ->assertSeeText($this->store->store_name);

        $this->store->forceFill(['status' => SellerStatus::Suspended->value])->save();

        // Ownership and visibility are re-checked on every render, not only
        // on mount, so the next round trip 404s.
        $screen->call('showTab', 'about')->assertNotFound();
    }

    public function test_the_profile_tabs_only_accept_their_own_keys(): void
    {
        Livewire::test(StoreProfile::class, ['id' => $this->store->id])
            ->call('showTab', 'about')
            ->assertSet('tab', 'about')
            // Reviews became a tab of its own (103ef235).
            ->call('showTab', 'reviews')
            ->assertSet('tab', 'reviews')
            ->call('showTab', 'orders')
            ->assertSet('tab', 'products');
    }

    public function test_the_about_tab_prints_the_approval_date_as_dd_mm_yyyy(): void
    {
        $expected = IstDate::date($this->store->approved_at);

        $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}\/\d{4}$/', $expected);

        Livewire::test(StoreProfile::class, ['id' => $this->store->id])
            ->call('showTab', 'about')
            ->assertSeeText('On ZOONE ONE since')
            ->assertSeeText($expected);
    }

    public function test_the_profile_tells_a_signed_in_customer_whether_the_store_reaches_them(): void
    {
        $this->makeAddress();

        $this->actingAs($this->customer)
            ->get(route('customer.store', ['id' => $this->store->id]))
            ->assertOk()
            ->assertSeeText('This store delivers to');
    }

    public function test_a_guest_is_told_nothing_about_any_address(): void
    {
        $this->makeAddress();

        $this->get(route('customer.store', ['id' => $this->store->id]))
            ->assertOk()
            ->assertDontSeeText('This store delivers to')
            ->assertDontSeeText('Your address');
    }

    /** Approves the pending rival and adds more approved stores to page past. */
    private function approveManyStores(int $count): void
    {
        $this->giveVerifiedKyc($this->pending);
        app(ApproveSellerAction::class)
            ->handle($this->pending, $this->marketplaceAdmin);
        $this->pending->refresh()->forceFill(['is_published' => true])->save();

        for ($i = 0; $i < $count - 1; $i++) {
            $store = Seller::query()->create([
                'user_id' => $this->owner->id,
                'store_name' => 'Smoke Branch '.$i,
                'slug' => 'smoke-branch-'.$i,
                'phone' => '9900110066',
                'address_line' => $i.' Branch Road',
                'city' => 'Pune',
                'state' => 'Maharashtra',
                'pincode' => '411003',
                'lat' => '18.5200000',
                'lng' => '73.8500000',
                'zone_radius_km' => '5.00',
                'delivery_type' => DeliveryType::Seller->value,
            ]);

            $this->giveVerifiedKyc($store);
            app(ApproveSellerAction::class)
                ->handle($store, $this->marketplaceAdmin);
            $store->refresh()->forceFill(['is_published' => true])->save();
        }
    }
}
