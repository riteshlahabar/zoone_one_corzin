<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Coupon\CreateStoreCouponAction;
use App\Actions\Coupon\Data\CouponData;
use App\Actions\Coupon\DeactivateCouponAction;
use App\Actions\Subscription\ManageStoreSubscriptionAction;
use App\Enums\BusinessType;
use App\Enums\StaffPermission;
use App\Models\Coupon;
use App\Models\Seller;
use App\Support\IstDate;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Marketing\Livewire\AddOfferPopup;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\OfferTurn;
use Modules\Seller\Store\Livewire\StoreList;
use Modules\Seller\Subscription\Livewire\PublishStorePopup;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\Smoke\Concerns\MakesPlanCoupons;
use Tests\TestCase;

/**
 * Owner, 30-12-2026: a popup asks the seller to add an offer, for each store on
 * its own: after every switch to it and every sign-in, until the store has one.
 * When it opens, for which store, and for whom. How the seller arrives is in
 * AddOfferPopupArrivalSmokeTest.
 *
 *   php artisan test --testsuite=Smoke --filter=AddOfferPopupSmokeTest
 */
final class AddOfferPopupSmokeTest extends TestCase
{
    use BuildsAnOrder, BuildsSellerStaff, MakesCoupons, MakesPlanCoupons, RefreshDatabase;

    private const TITLE = 'Add your first offer';

    private const DUE = 'data-offer-due';

    private const PUBLISH_DUE = 'data-publish-due';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('offer-popup');
        $this->actingAs($this->owner);
    }

    public function test_it_opens_on_the_dashboard_and_says_why(): void
    {
        $this->dashboard()->assertSee(self::DUE, false)->assertDontSee(self::TITLE);

        $popup = $this->popup()->assertSet('open', false)->assertDontSee(self::TITLE)
            ->call('showDue')->assertSet('open', true)->assertDontSee(self::DUE, false)
            ->assertSee('Add your first offer for Smoke Kitchen')->assertSee('Offers bring more customers to your shop. Add one in a minute.')
            ->assertSee('Add offer')->assertSee('Later')->assertSee('aria-label="Close"', false);

        $popup->call('later')->assertSet('open', false)->assertDontSee(self::TITLE);
        // Closed is closed until the next switch or sign-in, also for a repeated call from the same page.
        $popup->call('showDue')->assertSet('open', false);
        $this->dashboard()->assertDontSee(self::DUE, false);
        $this->myStores()->assertDontSee(self::DUE, false);
    }

    public function test_add_offer_opens_the_coupon_form(): void
    {
        $this->popup()->call('showDue')->call('addOffer')->assertRedirect(route('seller.coupon.create'));
        $this->get(route('seller.coupon.create'))->assertOk()->assertSee('New coupon')->assertDontSee(self::DUE, false);
    }

    public function test_only_the_dashboard_and_my_stores_have_it(): void
    {
        foreach (['seller.item.index', 'seller.coupon.index', 'seller.subscription.index', 'seller.kyc', 'seller.store.profile'] as $page) {
            $this->get(route($page))->assertOk()->assertDontSee(self::DUE, false);
        }

        $this->assertTrue($this->hasTurn());
        $this->myStores()->assertSee(self::DUE, false);
        $this->dashboard()->assertSee(self::DUE, false);
    }

    /** The seller was typing, or left before it opened: the page never called, so the turn is not used up. */
    public function test_a_page_that_did_not_show_it_does_not_use_up_the_turn(): void
    {
        $this->dashboard()->assertSee(self::DUE, false);
        $this->popup();

        $this->assertTrue($this->hasTurn());
        $this->dashboard()->assertSee(self::DUE, false);
    }

    public function test_each_switch_to_the_store_shows_it_again_on_my_stores(): void
    {
        $second = $this->makeSecondStore('<b>Bold</b> & Sons');
        $this->popup()->call('showDue')->assertSet('open', true);

        // The open store picked again is no switch.
        $this->switchTo($this->store);
        $this->myStores()->assertDontSee(self::DUE, false);

        foreach ([$second, $this->store, $second] as $store) {
            $this->switchTo($store);
            $this->myStores()->assertSee(self::DUE, false);
            $this->popup($store)->call('showDue')->assertSet('open', true)
                ->assertSee('Add your first offer for '.$store->store_name)->assertDontSee('<b>Bold</b>', false)->call('later');
            $this->myStores()->assertDontSee(self::DUE, false);
            $this->dashboard()->assertDontSee(self::DUE, false);
        }

        // Edit opens a form, without the popup; it waits for the next page that has it.
        Livewire::test(StoreList::class)->call('openStore', (int) $this->store->id, 'edit')->assertRedirect(route('seller.store.profile'));
        $this->get(route('seller.store.profile'))->assertOk()->assertDontSee(self::DUE, false);
        $this->dashboard()->assertSee(self::DUE, false);
    }

    public function test_a_store_with_any_coupon_never_gets_it(): void
    {
        $day = fn (int $days): string => IstDate::now()->addDays($days)->format('Y-m-d\TH:i');
        $states = [
            'running' => fn () => $this->makeCoupon(),
            'switched off' => fn () => $this->makeCoupon(['is_active' => false]),
            'scheduled' => fn () => $this->makeCoupon(['starts_at' => $day(3)]),
            'ended' => fn () => $this->makeCoupon(['starts_at' => $day(-9), 'ends_at' => $day(-2)]),
            'used up' => fn () => $this->makeCoupon(['usage_limit' => 1])->forceFill(['used_count' => 1])->save(),
            'deactivated by ZooneOne' => fn () => app(DeactivateCouponAction::class)->handle($this->makeCoupon(), $this->marketplaceAdmin),
            'made by ZooneOne' => fn () => app(CreateStoreCouponAction::class)->handle($this->store, CouponData::fromArray([
                'code' => 'ADMIN10', 'title' => 'By ZooneOne', 'type' => 'flat', 'applies_to' => 'both', 'flat_off_rupees' => '10',
                'starts_at' => $day(-1), 'ends_at' => $day(5), 'per_customer_limit' => 1, 'is_active' => true,
            ]), $this->marketplaceAdmin),
        ];
        $second = $this->makeSecondStore();
        $openBefore = $this->popup();

        foreach ($states as $state => $make) {
            $make();
            $this->assertSame(1, Coupon::query()->count(), $state);

            $this->dashboard()->assertDontSee(self::DUE, false);
            $this->popup()->call('showDue')->assertSet('open', false);
            // A page from before the offer was made.
            $openBefore->call('showDue')->assertSet('open', false);
            $this->switchTo($second);
            $this->switchTo($this->store);
            $this->myStores()->assertDontSee(self::DUE, false);

            Coupon::query()->delete();
        }

        $this->dashboard()->assertSee(self::DUE, false);
    }

    public function test_a_store_type_without_coupons_never_gets_it(): void
    {
        foreach ([[BusinessType::Lodging, false], [BusinessType::Food, true], [BusinessType::Service, true]] as [$type, $offered]) {
            $this->marketplaceCategory->forceFill(['business_type' => $type->value])->save();

            $offered ? $this->dashboard()->assertSee(self::DUE, false) : $this->dashboard()->assertDontSee(self::DUE, false);
            $this->popup()->call('showDue')->assertSet('open', $offered);
            app(OfferTurn::class)->renew((int) $this->store->id);
        }
    }

    public function test_only_staff_with_the_coupons_permission_get_it(): void
    {
        $without = $this->makeStaff([StaffPermission::Orders, StaffPermission::Products, StaffPermission::Settings]);
        $this->actingAs($without->user);
        $this->dashboard()->assertDontSee(self::DUE, false);
        $this->myStores()->assertDontSee(self::DUE, false);
        $this->popup()->assertForbidden();
        $this->assertTrue($this->hasTurn());

        $with = $this->makeStaff([StaffPermission::Coupons]);
        $this->actingAs($with->user);
        $this->myStores()->assertSee(self::DUE, false);
        $this->dashboard()->assertSee(self::DUE, false);
        $this->popup()->call('showDue')->assertSet('open', true)->call('addOffer')->assertRedirect(route('seller.coupon.create'));
        $this->get(route('seller.coupon.create'))->assertOk();
        $this->dashboard()->assertDontSee(self::DUE, false);
    }

    public function test_an_offer_in_one_store_makes_no_difference_to_another(): void
    {
        $second = $this->makeSecondStore();
        $this->makeCoupon();
        $this->myStores()->assertDontSee(self::DUE, false);

        $this->switchTo($second);
        $this->myStores()->assertSee(self::DUE, false);
        $popup = $this->popup($second)->call('showDue')->assertSet('open', true);

        // Another tab opened the first store meanwhile: the form is still the popup's store's.
        app(CurrentStore::class)->select((int) $this->store->id);
        $popup->call('addOffer')->assertRedirect(route('seller.coupon.create'));
        $this->assertSame((int) $second->id, (int) app(CurrentStore::class)->get()?->id);
    }

    public function test_the_publish_popup_goes_first_and_this_one_is_not_lost(): void
    {
        $second = $this->makeSecondStore();
        $second->forceFill(['is_published' => false])->save();
        app(ManageStoreSubscriptionAction::class)->assign($second, $this->plan(), 'UTR-1', $this->marketplaceAdmin);

        // Due for another store of the account, and still only one popup on the page.
        foreach ([$this->store, $second] as $open) {
            $this->switchTo($open);
            $this->dashboard()->assertSee(self::PUBLISH_DUE, false)->assertDontSee(self::DUE, false);
        }
        // My Stores has no publish popup: it leaves the turn to it all the same.
        $this->myStores()->assertDontSee(self::DUE, false);
        $this->assertTrue($this->hasTurn($second));

        Livewire::test(PublishStorePopup::class, ['storeId' => (int) $second->id])->call('showDue')->assertSet('open', true);
        $this->dashboard()->assertDontSee(self::PUBLISH_DUE, false)->assertSee(self::DUE, false);
        $this->popup($second)->call('showDue')->assertSet('open', true);
    }

    public function test_two_tabs_open_it_once(): void
    {
        [$one, $two] = [$this->popup(), $this->popup()];
        $one->call('showDue')->assertSet('open', true);
        $two->call('showDue')->assertSet('open', false);

        // Both at the same moment: the second one still reads the session from before.
        [$turn, $id] = [app(OfferTurn::class), (int) $this->store->id];
        $turn->renew($id);
        $this->assertTrue($turn->take($id));
        session()->forget('seller.offer_shown.'.$id);
        $this->assertFalse($turn->take($id));
    }

    public function test_the_browser_cannot_choose_the_store_or_open_it(): void
    {
        foreach (['storeId' => 99, 'due' => false, 'open' => true] as $property => $value) {
            try {
                $this->popup()->set($property, $value);
                $this->fail("{$property} was accepted from the browser.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->assertTrue(true);
            }
        }

        $rival = $this->makeRivalStore('offer-popup');
        $this->popup($rival)->call('showDue')->assertNotFound();
        $this->popup($rival)->call('addOffer')->assertNotFound();
        $this->assertFalse(app(CurrentStore::class)->select((int) $rival->id));
    }

    public function test_the_dashboard_asks_for_coupons_once_and_not_after_it_was_shown(): void
    {
        $asked = 0;
        DB::listen(function (QueryExecuted $query) use (&$asked): void {
            $asked += (int) str_contains($query->sql, 'from "coupons"');
        });

        $this->dashboard();
        $this->assertSame(1, $asked);

        $this->popup()->call('showDue');
        $asked = 0;
        $this->dashboard();
        $this->assertSame(0, $asked);
    }

    private function popup(?Seller $store = null): Testable
    {
        return Livewire::test(AddOfferPopup::class, ['storeId' => (int) ($store ?? $this->store)->id]);
    }

    private function dashboard(): TestResponse
    {
        return $this->get(route('seller.dashboard'))->assertOk();
    }

    private function myStores(): TestResponse
    {
        return $this->get(route('seller.stores.index'))->assertOk();
    }

    private function switchTo(Seller $store): void
    {
        Livewire::test(StoreList::class)->call('selectStore', (int) $store->id)->assertRedirect(route('seller.stores.index'));
    }

    private function hasTurn(?Seller $store = null): bool
    {
        return app(OfferTurn::class)->isOpen((int) ($store ?? $this->store)->id);
    }
}
