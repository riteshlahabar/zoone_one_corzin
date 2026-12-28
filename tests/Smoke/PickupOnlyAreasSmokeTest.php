<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Seller\Data\SalesCoverageData;
use App\Actions\Seller\SaveSalesCoverageAction;
use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Enums\StaffPermission;
use App\Exceptions\CoverageRejectedException;
use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Support\CoverageSummary;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Seller\Shell\SellerMenu;
use Modules\Seller\Store\Livewire\SalesCoverage;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\TestCase;

/**
 * A shop that only offers pickup has no Delivery Areas: its own city sees it,
 * and the areas it saved while it delivered wait until it delivers again.
 *
 * The fixture store sits at 411001 (Pune) and has saved all of Maharashtra
 * and New Delhi.
 *
 *   php vendor/bin/phpunit --testsuite=Smoke --filter=PickupOnlyAreasSmokeTest
 */
final class PickupOnlyAreasSmokeTest extends TestCase
{
    use BuildsACustomerBasket, BuildsSellerStaff, RefreshDatabase;

    private const PAGE = 'seller.store.coverage';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('pickup-areas');
        $this->seed(PincodeSeeder::class);
        // Aurangabad is a city of two states.
        $this->place('431001', 'Aurangabad', 'Maharashtra');
        $this->place('824101', 'Aurangabad', 'Bihar');

        app(SaveSalesCoverageAction::class)->handle($this->store, SalesCoverageData::fromInput(
            false, ['Maharashtra'], ['Delhi|New Delhi'], [],
        ));
    }

    public function test_only_its_own_city_sees_a_pickup_only_shop_whatever_was_saved(): void
    {
        $this->deliverBy(DeliveryType::Seller);
        $this->assertSame(['110001', '400001', '411001', '411014', '411017', '431001'], $this->servedAmong());

        $this->deliverBy(DeliveryType::Pickup);
        $this->assertSame(['411001', '411014'], $this->servedAmong());

        $this->store->forceFill(['covers_all_india' => true])->save();
        $this->assertSame(['411001', '411014'], $this->servedAmong(), 'All India is not read either.');
        $this->store->forceFill(['covers_all_india' => false])->save();

        foreach ([DeliveryType::Both, DeliveryType::Seller] as $type) {
            $this->deliverBy($type);
            $this->assertSame(['110001', '400001', '411001', '411014', '411017', '431001'], $this->servedAmong(), 'The saved areas count again.');
        }
        $this->assertSame(2, $this->store->coverages()->count());
    }

    public function test_the_city_is_the_lists_and_belongs_to_one_state(): void
    {
        // The seller typed another city: the list's word for the pincode counts.
        $this->store->update(['delivery_type' => DeliveryType::Pickup, 'city' => 'Mumbai', 'pincode' => '431001']);
        $this->assertSame(['431001'], $this->servedAmong());
        $this->assertSame('Aurangabad', app(CoverageSummary::class)->for($this->store));

        // A shop pincode the list does not hold has no city to share.
        $this->store->update(['city' => 'Pune', 'pincode' => '411099']);
        $this->assertSame(['411099'], $this->servedAmong());
        $this->assertSame('Pincode 411099', app(CoverageSummary::class)->for($this->store));
    }

    #[TestWith([null, true])]
    #[TestWith([BusinessType::Product, true])]
    #[TestWith([BusinessType::Food, true])]
    #[TestWith([BusinessType::Service, false])]
    #[TestWith([BusinessType::Lodging, false])]
    public function test_only_a_store_that_takes_orders_can_be_pickup_only(?BusinessType $type, bool $pickupOnly): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => $type?->value])->save();
        $this->deliverBy(DeliveryType::Pickup);

        $this->assertSame($pickupOnly, $this->store->isPickupOnly());
        $this->assertSame($pickupOnly ? ['411001', '411014'] : ['110001', '400001', '411001', '411014', '411017', '431001'], $this->servedAmong());
        $this->assertSame(! $pickupOnly, $this->menuOffersAreas($this->store));

        $page = $this->actingAs($this->owner)->get(route(self::PAGE));
        $pickupOnly ? $page->assertRedirectToRoute('seller.store.profile') : $page->assertOk();
    }

    public function test_the_page_and_a_save_are_refused_and_nothing_changes(): void
    {
        $open = Livewire::actingAs($this->owner)->test(SalesCoverage::class)->assertOk();
        $this->deliverBy(DeliveryType::Pickup);

        // A page opened before the shop became pickup only.
        $open->set('allIndia', true)->call('save')->assertRedirectToRoute('seller.store.profile');

        $this->actingAs($this->owner)->get(route(self::PAGE))->assertRedirectToRoute('seller.store.profile');
        $this->get(route('seller.store.profile'))->assertOk()
            ->assertSeeText('A pickup-only shop needs no delivery areas.')
            ->assertDontSee('href="'.route(self::PAGE).'"', false);

        try {
            app(SaveSalesCoverageAction::class)->handle($this->store, SalesCoverageData::fromInput(true, [], [], []));
            $this->fail('The action must refuse a pickup-only shop itself.');
        } catch (CoverageRejectedException) {
        }

        $this->assertFalse($this->store->refresh()->covers_all_india);
        $this->assertSame(2, $this->store->coverages()->count());
    }

    public function test_the_menu_follows_the_toggles_at_once(): void
    {
        $this->actingAs($this->owner)->get(route('seller.dashboard'))->assertOk()->assertSeeText('Delivery Areas');

        $form = Livewire::actingAs($this->owner)->test(StoreProfileForm::class)
            ->set('form.offers_delivery', false)->set('form.offers_pickup', true)
            ->call('submit')->assertHasNoErrors();
        $this->get(route('seller.dashboard'))->assertOk()->assertDontSeeText('Delivery Areas')->assertSeeText('Selling to Pune');

        $form->set('form.offers_delivery', true)->call('submit')->assertHasNoErrors();
        $this->get(route('seller.dashboard'))->assertOk()->assertSeeText('Delivery Areas');
        $this->get(route(self::PAGE))->assertOk()->assertSeeText('Save Delivery Areas');
    }

    public function test_each_store_and_a_staff_user_follow_the_open_stores_choice(): void
    {
        $second = $this->makeSecondStore();
        $this->deliverBy(DeliveryType::Pickup);
        $staff = $this->makeStaff([StaffPermission::Settings], [$this->store, $second])->user;

        foreach ([$this->owner, $staff] as $user) {
            $this->actingAs($user)->withSession(['seller.store_id' => $this->store->id])
                ->get(route(self::PAGE))->assertRedirectToRoute('seller.store.profile');
            $this->actingAs($user)->withSession(['seller.store_id' => $second->id])
                ->get(route(self::PAGE))->assertOk()->assertSeeText('Delivery Areas');
        }
    }

    public function test_the_admin_count_and_the_storefront_agree(): void
    {
        $second = $this->makeSecondStore();
        $second->forceFill(['delivery_type' => DeliveryType::Pickup->value, 'pincode' => '431001', 'covers_all_india' => true])->save();

        foreach ([BusinessType::Food, BusinessType::Service] as $business) {
            $this->marketplaceCategory->forceFill(['business_type' => $business->value])->save();

            foreach (DeliveryType::cases() as $type) {
                $this->deliverBy($type);
                $counts = app(PincodeRepositoryContract::class)->listQuery()->get()->pluck('sellers_count', 'pincode');

                foreach ($counts as $pincode => $count) {
                    $this->assertCount((int) $count, $this->served((string) $pincode), "{$business->value}, {$type->value}, {$pincode}");
                }
            }
        }
    }

    public function test_customers_of_the_city_find_the_shop_and_collect_from_it(): void
    {
        $item = $this->makePublishedItem('Family pack', '200');
        $this->deliverBy(DeliveryType::Pickup);

        $this->withSession([CustomerLocation::SESSION_KEY => '411014'])->get(route('customer.stores'))->assertOk()->assertSeeText('Smoke Kitchen');
        $this->withSession([CustomerLocation::SESSION_KEY => '400001'])->get(route('customer.stores'))->assertOk()->assertDontSeeText('Smoke Kitchen');
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()->assertSeeText('Serves Pune')->assertDontSeeText('Maharashtra, New Delhi');

        Livewire::test(ItemDetail::class, ['id' => $item->id])
            ->assertSee('Check pickup availability')->assertDontSee('Check delivery availability')
            ->set('pincode', '')->call('checkDelivery')->assertSee('Please enter your 6-digit PIN code.')
            ->set('pincode', '411014')->call('checkDelivery')->assertSee('sells to 411014')
            ->set('pincode', '400001')->call('checkDelivery')->assertSee('does not sell to 400001');

        $order = app(PlaceOrderAction::class)->handle(PlaceOrderData::pickup($this->addToBasket($item, 1)));
        $this->assertSame([DeliveryType::Pickup, 20000], [$order->delivery_type, (int) $order->grand_total_paise]);
    }

    public function test_a_shop_that_delivers_keeps_its_wording(): void
    {
        $item = $this->makePublishedItem('Family pack', '200');

        Livewire::test(ItemDetail::class, ['id' => $item->id])->assertSee('Check delivery availability')
            ->set('pincode', '')->call('checkDelivery')->assertSee('Please enter the 6-digit PIN code you want delivery to.')
            ->set('pincode', '400001')->call('checkDelivery')->assertSee('delivers to 400001');
        $this->assertSame('Pincode 411001, Maharashtra, New Delhi', app(CoverageSummary::class)->for($this->store));
    }

    /* ------------------------------------------------------------ helpers */

    private function deliverBy(DeliveryType $type): void
    {
        $this->store->refresh()->update(['delivery_type' => $type]);
    }

    private function place(string $pincode, string $city, string $state): void
    {
        PincodeCentroid::query()->create(['pincode' => $pincode, 'city' => $city, 'state' => $state]);
    }

    /** @return list<int> */
    private function served(string $pincode): array
    {
        return app(ServingStoreRepositoryContract::class)->idsServingPincode($pincode);
    }

    /** @return list<string> the pincodes, of eight that differ, that the store sells to */
    private function servedAmong(): array
    {
        $serving = app(ServingStoreRepositoryContract::class);

        return array_values(array_filter(
            ['110001', '400001', '411001', '411014', '411017', '411099', '431001', '824101'],
            function (string $pincode) use ($serving): bool {
                $listed = in_array((int) $this->store->id, $this->served($pincode), true);
                $this->assertSame($listed, $serving->sellerServesPincode($this->store, $pincode), "One store and the listing disagree on {$pincode}.");

                return $listed;
            },
        ));
    }

    private function menuOffersAreas(Seller $store): bool
    {
        return collect(app(SellerMenu::class)->for($store->fresh(), mayTrade: true))
            ->pluck('children')->filter()->flatten(1)->contains('route', self::PAGE);
    }
}
