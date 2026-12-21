<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Seller\ApproveSellerAction;
use App\Actions\Seller\Data\SalesCoverageData;
use App\Actions\Seller\SaveSalesCoverageAction;
use App\Exceptions\CheckoutBlockedException;
use App\Exceptions\CoverageRejectedException;
use App\Models\PincodeCentroid;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Support\CustomerLocation;
use App\Support\IndianStates;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Modules\Admin\Pincode\Livewire\PincodeList;
use Modules\Customer\Shell\Livewire\LocationPicker;
use Modules\Seller\Store\Livewire\SalesCoverage;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Seller sales coverage: each level, approval gating, the no-sellers notice,
 * the read-only admin list, the checkout block and the seller's own scope.
 *
 * The fixture store sits at 411001 (Pune). Seeded master rows: Pune,
 * Pimpri-Chinchwad, Mumbai (Maharashtra) and 110001 New Delhi (Delhi).
 *
 *   php artisan test --testsuite=Smoke --filter=SellerCoverageSmokeTest
 */
final class SellerCoverageSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('coverage');
        $this->seed(PincodeSeeder::class);
    }

    public function test_the_shop_pincode_is_always_covered_and_nothing_else_by_default(): void
    {
        $this->assertServed('411001');
        $this->assertNotServed('411004');
    }

    public function test_pincode_level_coverage(): void
    {
        $this->saveCoverage(pincodes: ['411004']);

        $this->assertServed('411004');
        $this->assertNotServed('411014');
    }

    public function test_city_level_coverage_matches_city_within_its_state(): void
    {
        $this->saveCoverage(cities: ['Maharashtra|Pimpri-Chinchwad']);

        $this->assertServed('411017');
        $this->assertServed('411033');
        $this->assertNotServed('400001');
    }

    public function test_state_level_coverage(): void
    {
        $this->saveCoverage(states: ['Maharashtra']);

        $this->assertServed('400001');
        $this->assertNotServed('110001');
    }

    public function test_all_india_covers_every_pincode(): void
    {
        $this->saveCoverage(allIndia: true);

        $this->assertServed('110001');
        $this->assertTrue($this->store->refresh()->covers_all_india);
    }

    public function test_picks_outside_the_pincode_master_are_refused(): void
    {
        Livewire::actingAs($this->owner)->test(SalesCoverage::class)
            ->call('addPincode', '999999')->assertHasErrors('pincodes')
            ->call('addCity', 'Maharashtra|Atlantis')->assertHasErrors('cities')
            ->set('states', ['Narnia'])->call('save')->assertHasErrors('states.0');

        $this->assertSame(0, $this->store->coverages()->count());
    }

    public function test_coverage_is_live_only_once_the_store_is_approved(): void
    {
        $rival = $this->makeRivalStore('coverage');
        $rival->forceFill(['covers_all_india' => true])->save();

        $this->assertNotContains($rival->id, $this->served('110001'));

        $this->giveVerifiedKyc($rival);
        app(ApproveSellerAction::class)->handle($rival, $this->marketplaceAdmin);
        $rival->refresh()->forceFill(['is_published' => true])->save();

        $this->assertContains($rival->id, $this->served('110001'));
    }

    public function test_no_sellers_notice_and_change_pincode_action(): void
    {
        $this->withSession([CustomerLocation::SESSION_KEY => '110001'])
            ->get(route('customer.stores'))
            ->assertOk()
            ->assertSeeText('No seller is available for pincode 110001 yet.')
            ->assertSeeText('Change pincode')
            ->assertDontSeeText('Smoke Kitchen');

        $this->withSession([CustomerLocation::SESSION_KEY => '411001'])
            ->get(route('customer.stores'))
            ->assertOk()
            ->assertDontSeeText('No seller is available')
            ->assertSeeText('Smoke Kitchen');
    }

    public function test_a_malformed_pincode_gets_the_field_message_and_a_valid_unknown_one_is_accepted(): void
    {
        Livewire::test(LocationPicker::class)
            ->set('pincode', '4110')->call('apply')
            ->assertHasErrors('pincode')
            ->assertSee('Enter a valid 6-digit pincode.');
        $this->assertNull(session(CustomerLocation::SESSION_KEY));

        Livewire::test(LocationPicker::class)->set('pincode', '411099')->call('apply')->assertHasNoErrors();
        $this->assertSame('411099', session(CustomerLocation::SESSION_KEY));
    }

    public function test_admin_pincode_list_is_read_only_with_seller_counts(): void
    {
        $this->assertFalse(Route::has('admin.pincode.create'));
        $this->assertFalse(Route::has('admin.pincode.edit'));

        $this->actingAs($this->marketplaceAdmin)->get(route('admin.pincode.index'))->assertOk();
        $this->actingAs($this->owner)->get(route('admin.pincode.index'))->assertForbidden();

        $this->saveCoverage(cities: ['Maharashtra|Mumbai']);

        Livewire::actingAs($this->marketplaceAdmin)->test(PincodeList::class)
            ->set('filters.has_sellers', 'yes')
            ->assertSee('411001')->assertSee('400001')
            ->assertDontSee('110001')
            ->assertDontSee('Add pincode');
    }

    public function test_checkout_refuses_an_address_the_store_does_not_cover(): void
    {
        $cart = $this->addToBasket($this->makePublishedItem('Family pack', '200'), 2);
        $address = $this->makeAddress(['pincode' => '110001', 'city' => 'New Delhi', 'state' => 'Delhi']);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('does not deliver to pincode 110001');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $address));
    }

    public function test_a_seller_edits_only_its_own_coverage(): void
    {
        $rival = $this->makeRivalStore('coverage');

        Livewire::actingAs($this->owner)->test(SalesCoverage::class)
            ->set('states', ['Delhi'])->call('save')->assertHasNoErrors();

        $this->assertSame(['Delhi'], $this->store->coverages()->pluck('state')->all());
        $this->assertSame(0, $rival->coverages()->count());

        $this->actingAs($this->owner)->get(route('seller.store.coverage'))
            ->assertOk()->assertSeeText(['Delivery Areas', 'Save Delivery Areas'])->assertDontSeeText('Sales coverage')->assertSee('411001');
    }

    public function test_every_state_is_offered_and_saved_even_with_no_pincode_of_it_in_the_list(): void
    {
        $this->actingAs($this->owner)->get(route('seller.store.coverage'))->assertOk()
            ->assertSee('<option value="Gujarat"', false)->assertSee('<option value="West Bengal"', false);

        $this->saveCoverage(states: IndianStates::ALL);
        $this->assertEqualsCanonicalizing(IndianStates::ALL, $this->store->coverages()->pluck('state')->all());

        $this->saveCoverage(states: ['Gujarat']);
        $this->assertNotServed('380001');

        PincodeCentroid::query()->create(['pincode' => '380001', 'city' => 'Ahmedabad', 'state' => 'Gujarat']);
        $this->assertServed('380001');
    }

    public function test_a_failed_save_keeps_the_chosen_states_and_an_unknown_state_is_refused_by_the_action(): void
    {
        Livewire::actingAs($this->owner)->test(SalesCoverage::class)
            ->set('states', ['Gujarat'])->set('cities', ['Maharashtra|Atlantis'])
            ->call('save')->assertHasErrors('cities')->assertSet('states', ['Gujarat'])
            ->set('cities', [])->call('save')->assertHasNoErrors();

        $this->expectException(CoverageRejectedException::class);
        app(SaveSalesCoverageAction::class)->handle($this->store, SalesCoverageData::fromInput(false, ['Narnia'], [], []));
    }

    public function test_a_city_not_in_the_list_says_what_to_do_instead(): void
    {
        Livewire::actingAs($this->owner)->test(SalesCoverage::class)
            ->set('cityTerm', 'Sur')->assertSee('No city or district starting with')->assertSee('add its pincodes')
            ->set('cityTerm', 'Pun')->assertDontSee('No city or district starting with');
    }

    /* ------------------------------------------------------------ helpers */

    /** @param list<string> $states @param list<string> $cities @param list<string> $pincodes */
    private function saveCoverage(bool $allIndia = false, array $states = [], array $cities = [], array $pincodes = []): void
    {
        Livewire::actingAs($this->owner)->test(SalesCoverage::class)
            ->set('allIndia', $allIndia)
            ->set('states', $states)
            ->set('cities', $cities)
            ->set('pincodes', $pincodes)
            ->call('save')
            ->assertHasNoErrors();
    }

    /** @return list<int> */
    private function served(string $pincode): array
    {
        return app(ServingStoreRepositoryContract::class)->idsServingPincode($pincode);
    }

    private function assertServed(string $pincode): void
    {
        $this->assertContains($this->store->id, $this->served($pincode), "Expected {$pincode} to be covered.");
        $this->assertTrue(app(ServingStoreRepositoryContract::class)->sellerServesPincode($this->store, $pincode));
    }

    private function assertNotServed(string $pincode): void
    {
        $this->assertNotContains($this->store->id, $this->served($pincode), "Expected {$pincode} not to be covered.");
    }
}
