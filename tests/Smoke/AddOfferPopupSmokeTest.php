<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Coupon\ClaimOfferPromptAction;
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
use Modules\Seller\Subscription\Livewire\PublishStorePopup;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\Smoke\Concerns\MakesPlanCoupons;
use Tests\TestCase;

/**
 * Owner, 28-12-2026: a popup asks the seller to add an offer, once a day until
 * the store has one. When it opens, for which store, and for whom. How the
 * seller arrives is in AddOfferPopupArrivalSmokeTest.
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
            ->assertSee(self::TITLE)->assertSee('Offers bring more customers to your shop. Add one in a minute.')
            ->assertSee('Add offer')->assertSee('Later')->assertSee('aria-label="Close"', false);

        $popup->call('later')->assertSet('open', false)->assertDontSee(self::TITLE);
        // Closed is closed for today, also for a repeated call from the same page.
        $popup->call('showDue')->assertSet('open', false);
        $this->dashboard()->assertDontSee(self::DUE, false);
    }

    public function test_add_offer_opens_the_coupon_form(): void
    {
        $this->popup()->call('showDue')->call('addOffer')->assertRedirect(route('seller.coupon.create'));
        $this->get(route('seller.coupon.create'))->assertOk()->assertSee('New coupon')->assertDontSee(self::DUE, false);
    }

    public function test_only_the_dashboard_has_it(): void
    {
        foreach (['seller.stores.index', 'seller.item.index', 'seller.coupon.index', 'seller.subscription.index', 'seller.kyc'] as $page) {
            $this->get(route($page))->assertOk()->assertDontSee(self::DUE, false);
        }

        $this->assertNull($this->shownOn());
    }

    /** The seller was typing, or left before it opened: the page never called, so the day is not used up. */
    public function test_a_page_that_did_not_show_it_does_not_use_up_the_day(): void
    {
        $this->dashboard()->assertSee(self::DUE, false);
        $this->popup();

        $this->assertNull($this->shownOn());
        $this->dashboard()->assertSee(self::DUE, false);
    }

    public function test_the_day_is_the_indian_calendar_day(): void
    {
        // 23:50 IST and 00:10 IST are one day in UTC, and two in India.
        $this->travelTo(IstDate::parse('28/12/2026')->setTime(23, 50));
        $this->popup()->call('showDue')->assertSet('open', true);
        $this->assertSame('2026-12-28', $this->shownOn());
        $this->dashboard()->assertDontSee(self::DUE, false);

        $this->travelTo(IstDate::parse('29/12/2026')->setTime(0, 10));
        $this->dashboard()->assertSee(self::DUE, false);
        $this->popup()->call('showDue')->assertSet('open', true);
        $this->assertSame('2026-12-29', $this->shownOn());

        // 05:40 IST is a new day in UTC only.
        $this->travelTo(IstDate::parse('29/12/2026')->setTime(5, 40));
        $this->dashboard()->assertDontSee(self::DUE, false);
        $this->popup()->call('showDue')->assertSet('open', false);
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
        $openBefore = $this->popup();

        foreach ($states as $state => $make) {
            $make();
            $this->assertSame(1, Coupon::query()->count(), $state);

            $this->dashboard()->assertDontSee(self::DUE, false);
            $this->popup()->call('showDue')->assertSet('open', false);
            // A page from before the offer was made.
            $openBefore->call('showDue')->assertSet('open', false);
            $this->travel(2)->days();
            $this->dashboard()->assertDontSee(self::DUE, false);
            $this->travelBack();

            Coupon::query()->delete();
        }

        $this->assertNull($this->shownOn());
        $this->dashboard()->assertSee(self::DUE, false);
    }

    public function test_a_store_type_without_coupons_never_gets_it(): void
    {
        foreach ([[BusinessType::Lodging, false], [BusinessType::Food, true], [BusinessType::Service, true]] as [$type, $offered]) {
            $this->marketplaceCategory->forceFill(['business_type' => $type->value])->save();

            $offered ? $this->dashboard()->assertSee(self::DUE, false) : $this->dashboard()->assertDontSee(self::DUE, false);
            $this->popup()->call('showDue')->assertSet('open', $offered);
            Seller::query()->update(['offer_prompted_on' => null]);
        }
    }

    public function test_only_staff_with_the_coupons_permission_get_it(): void
    {
        $without = $this->makeStaff([StaffPermission::Orders, StaffPermission::Products, StaffPermission::Settings]);
        $this->actingAs($without->user);
        $this->dashboard()->assertDontSee(self::DUE, false);
        $this->popup()->assertForbidden();
        $this->assertNull($this->shownOn());

        $with = $this->makeStaff([StaffPermission::Coupons]);
        $this->actingAs($with->user);
        $this->dashboard()->assertSee(self::DUE, false);
        $this->popup()->call('showDue')->assertSet('open', true)->call('addOffer')->assertRedirect(route('seller.coupon.create'));
        $this->get(route('seller.coupon.create'))->assertOk();

        // One turn a day for the store, whoever saw it.
        $this->actingAs($this->owner);
        $this->dashboard()->assertDontSee(self::DUE, false);
    }

    public function test_each_store_has_its_own_turn(): void
    {
        $second = $this->makeSecondStore();
        $this->makeCoupon();
        $this->dashboard()->assertDontSee(self::DUE, false);

        app(CurrentStore::class)->select((int) $second->id);
        $this->dashboard()->assertSee(self::DUE, false);
        $popup = $this->popup($second)->call('showDue')->assertSet('open', true);
        $this->assertNull($this->shownOn());
        $this->assertSame(IstDate::today()->format('Y-m-d'), $this->shownOn($second));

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
            app(CurrentStore::class)->select((int) $open->id);
            $this->dashboard()->assertSee(self::PUBLISH_DUE, false)->assertDontSee(self::DUE, false);
        }
        $this->assertNull($this->shownOn($second));

        Livewire::test(PublishStorePopup::class, ['storeId' => (int) $second->id])->call('showDue')->assertSet('open', true);
        $this->dashboard()->assertDontSee(self::PUBLISH_DUE, false)->assertSee(self::DUE, false);
        $this->popup($second)->call('showDue')->assertSet('open', true);
    }

    public function test_two_tabs_open_it_once(): void
    {
        [$one, $two] = [$this->popup(), $this->popup()];
        $one->call('showDue')->assertSet('open', true);
        $two->call('showDue')->assertSet('open', false);

        $claim = app(ClaimOfferPromptAction::class);
        $this->assertFalse($claim->handle($this->store));
        $this->travel(1)->days();
        $this->assertTrue($claim->handle($this->store));
        $this->assertFalse($claim->handle($this->store));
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
        $this->assertNull($this->shownOn($rival));
    }

    public function test_the_dashboard_works_before_the_migration_ran(): void
    {
        $migration = require database_path('migrations/2026_12_28_400001_add_offer_prompted_on_to_sellers_table.php');
        $migration->down();
        $this->dashboard()->assertSee('Smoke Kitchen')->assertDontSee(self::DUE, false);
        $this->popup()->call('showDue')->assertSet('open', false);

        $migration->up();
        $this->dashboard()->assertSee(self::DUE, false);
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

    private function shownOn(?Seller $store = null): ?string
    {
        return ($store ?? $this->store)->refresh()->offer_prompted_on;
    }
}
