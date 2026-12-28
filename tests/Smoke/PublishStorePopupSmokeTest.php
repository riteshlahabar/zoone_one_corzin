<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\PublishStoreAction;
use App\Actions\Subscription\ActivateSubscriptionAction;
use App\Actions\Subscription\ConfirmSubscriptionPaymentAction;
use App\Actions\Subscription\ManageStoreSubscriptionAction;
use App\Actions\Subscription\RequestSubscriptionAction;
use App\Enums\RevenueModel;
use App\Enums\SellerStatus;
use App\Enums\StaffPermission;
use App\Enums\SubscriptionStatus;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Payment\Gateways\SimulatedGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Subscription\Livewire\PublishStorePopup;
use Modules\Seller\Subscription\Livewire\SubscriptionPlans;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\Smoke\Concerns\MakesPlanCoupons;
use Tests\TestCase;

/**
 * Owner, 28-12-2026: once a store's plan starts, a popup says "Now publish your
 * store". When it opens by itself, for which store, and for whom.
 *
 *   php artisan test --testsuite=Smoke --filter=PublishStorePopupSmokeTest
 */
final class PublishStorePopupSmokeTest extends TestCase
{
    use BuildsAnOrder, BuildsSellerStaff, MakesPlanCoupons, RefreshDatabase;

    private const TITLE = 'Your plan is active! Now publish your store';

    private const DUE = 'data-publish-due';

    private const BUTTON = 'data-publish-next';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('publish-popup');
        $this->store->forceFill(['is_published' => false])->save();
        $this->actingAs($this->owner);
    }

    public function test_a_free_plan_opens_it_once_and_the_button_stays(): void
    {
        $plan = $this->plan('Trial', '0');
        $this->subscriptionPage()->assertDontSee(self::DUE, false)->assertDontSee(self::BUTTON, false);

        Livewire::test(SubscriptionPlans::class)->call('choose', $plan->id)->call('subscribe')->assertHasNoErrors();
        // The popup says the next step, so the message does not.
        $this->assertSame('You are on the Trial plan.', session('success'));

        $this->subscriptionPage()->assertSee(self::DUE, false)->assertSee(self::BUTTON, false);
        $popup = $this->popup()->assertSet('open', false)->assertDontSee(self::TITLE)
            ->call('showDue')->assertSee(self::TITLE)->assertSee('Smoke Kitchen')->assertSee('Later');
        $popup->call('later')->assertDontSee(self::TITLE);

        // Reload, or another device: not by itself again, only from the button.
        $this->subscriptionPage()->assertDontSee(self::DUE, false)->assertSee(self::BUTTON, false);
        $this->dashboard()->assertDontSee(self::DUE, false);
        $this->popup()->call('showDue')->assertDontSee(self::TITLE)
            ->dispatch('publish-store-open')->assertSee(self::TITLE);
    }

    public function test_a_coupon_that_covers_the_whole_price_opens_it(): void
    {
        $this->payOnline();
        $this->planCoupon(['percent_off' => 100]);
        $this->applied($this->owner, $this->plan())->call('subscribe')->assertHasNoErrors();

        $this->assertSame('You are on the Growth plan.', session('success'));
        $this->subscriptionPage()->assertSee(self::DUE, false);
    }

    public function test_an_online_payment_opens_it_whoever_confirms_first(): void
    {
        $this->payOnline();
        $plan = $this->plan();
        Livewire::test(SubscriptionPlans::class)->call('choose', $plan->id)->call('subscribe');
        $this->subscriptionPage()->assertDontSee(self::DUE, false);

        $this->payFor($this->owner, $this->latestRequest($this->store));
        $this->assertSame('Payment received — you are on the Growth plan.', session('success'));
        $this->subscriptionPage()->assertSee(self::DUE, false);

        // A second store, where the webhook is faster than the browser.
        $second = $this->makeSecondStore();
        app(CurrentStore::class)->select((int) $second->id);
        Livewire::test(SubscriptionPlans::class)->call('choose', $plan->id)->call('subscribe');
        $request = $this->latestRequest($second);
        $paid = SimulatedGateway::paymentFor((string) $request->gateway_order_id);
        app(ConfirmSubscriptionPaymentAction::class)->fromWebhook((string) $request->gateway_order_id, $paid['payment_id'], (int) $request->price_paise);

        session()->forget(['success', 'error']);
        $this->payFor($this->owner, $request);
        $this->assertNull(session('error'));
        $this->assertSame('Payment received — you are on the Growth plan.', session('success'));
        $this->subscriptionPage()->assertSee(self::DUE, false);
        $this->popup($second)->call('showDue')->assertSee('Second Shop');

        // Still only with the gateway's own signature.
        Livewire::test(SubscriptionPlans::class)->call('confirmRazorpay', $request->gateway_order_id, $paid['payment_id'], 'forged');
        $this->assertStringContainsString('could not verify', (string) session('error'));
    }

    public function test_a_bank_payment_opens_it_on_the_next_visit(): void
    {
        $request = app(RequestSubscriptionAction::class)->handle($this->store, $this->plan(), 'UTR 4123456789', $this->owner);
        $this->dashboard()->assertDontSee(self::DUE, false);

        app(ActivateSubscriptionAction::class)->handle($request, $this->marketplaceAdmin);
        $this->dashboard()->assertSee(self::DUE, false);
        $this->popup()->call('showDue')->assertSee(self::TITLE);
        $this->dashboard()->assertDontSee(self::DUE, false);
    }

    public function test_no_popup_where_publishing_is_not_the_next_step(): void
    {
        $this->startPlan();
        $cases = [
            'published' => ['is_published' => true],
            'waiting for approval' => ['publish_requested_at' => now()],
            'suspended' => ['status' => SellerStatus::Suspended->value],
            'rejected' => ['status' => SellerStatus::Rejected->value],
            'commission only' => ['revenue_model' => RevenueModel::CommissionOnly->value],
        ];
        $before = $this->store->refresh()->getAttributes();

        foreach ($cases as $columns) {
            $this->store->forceFill($columns)->save();

            $this->popup()->assertSet('due', false)->call('showDue')->assertSet('open', false)
                ->dispatch('publish-store-open')->assertSet('open', false)->assertDispatched('store-publish-sent');
            SellerSubscription::query()->update(['publish_prompted_at' => null]);

            $this->store->forceFill(array_intersect_key($before, $columns))->save();
        }

        $this->popup()->assertSet('due', true);
    }

    public function test_a_renewal_of_a_published_store_keeps_its_message(): void
    {
        $this->startPlan();
        $this->store->forceFill(['is_published' => true])->save();
        Livewire::test(SubscriptionPlans::class)->call('choose', $this->plan('Trial', '0')->id)->call('subscribe');

        $this->assertSame('You are on the Trial plan. Your store is live.', session('success'));
        $this->subscriptionPage()->assertDontSee(self::DUE, false)->assertDontSee(self::BUTTON, false);

        // Hidden by its seller later, it does not ask to be published again.
        app(PublishStoreAction::class)->unpublish($this->store->refresh(), $this->owner);
        $this->dashboard()->assertDontSee(self::DUE, false);
        $this->subscriptionPage()->assertDontSee(self::DUE, false)->assertSee(self::BUTTON, false);
    }

    /** A refused store has something to correct first: only the button opens it, with the reason. */
    public function test_a_store_zooneone_refused_shows_the_reason_from_the_button(): void
    {
        $this->startPlan();
        $this->store->forceFill(['publish_reject_reason' => 'The shop photo is missing.'])->save();

        $this->subscriptionPage()->assertDontSee(self::DUE, false)->assertSee(self::BUTTON, false);
        $this->popup()->dispatch('publish-store-open')->assertSee('The shop photo is missing.');
    }

    public function test_it_names_the_store_of_the_plan_and_not_the_open_one(): void
    {
        $second = $this->makeSecondStore();
        $this->startPlan($second);

        // A new sign-in opens the first store; the plan is the second one's.
        $this->assertSame((int) $this->store->id, (int) app(CurrentStore::class)->get()?->id);
        $this->dashboard()->assertSee(self::DUE, false);
        $this->subscriptionPage()->assertDontSee(self::DUE, false);

        $this->popup($second)->call('showDue')->assertSee('Second Shop')->assertDontSee('Smoke Kitchen')
            ->assertSee('Add 5 more products to publish.')
            ->call('openStep')->assertRedirect(route('seller.item.create'));
        $this->assertSame((int) $second->id, (int) app(CurrentStore::class)->get()?->id);

        // With both due, the open store comes first.
        $this->startPlan();
        SellerSubscription::query()->update(['publish_prompted_at' => null]);
        app(CurrentStore::class)->select((int) $second->id);
        $this->dashboard()->assertSee('&quot;storeId&quot;:'.$second->id, false);
    }

    public function test_staff_and_other_sellers_never_reach_it(): void
    {
        $this->startPlan();
        $staff = $this->makeStaff(StaffPermission::cases());

        $this->actingAs($staff->user)->get(route('seller.dashboard'))->assertOk()->assertDontSee(self::DUE, false);
        Livewire::test(PublishStorePopup::class, ['storeId' => (int) $this->store->id])->assertForbidden();

        $this->actingAs($this->makeRivalStore('publish-popup')->owner);
        Livewire::test(PublishStorePopup::class, ['storeId' => (int) $this->store->id])->assertNotFound();
        $this->assertNull($this->store->refresh()->publish_requested_at);
    }

    public function test_the_browser_cannot_name_the_store_or_open_it(): void
    {
        $second = $this->makeSecondStore();

        foreach (['storeId' => $second->id, 'due' => true, 'open' => true, 'result' => 'published', 'refusal' => 'x'] as $property => $value) {
            try {
                $this->popup()->set($property, $value);
                $this->fail("{$property} was accepted from the browser.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_the_migration_counts_running_plans_as_shown(): void
    {
        $running = $this->startPlan();
        $waiting = app(RequestSubscriptionAction::class)->handle($this->makeSecondStore(), $this->plan('Yearly'), 'UTR 99887766', $this->owner);

        $migration = require database_path('migrations/2026_12_28_200001_add_publish_prompted_at_to_seller_subscriptions.php');
        $migration->down();
        $migration->up();

        $this->assertNotNull($running->refresh()->publish_prompted_at);
        $this->assertSame(SubscriptionStatus::Active, $running->status);
        $this->assertNull($waiting->refresh()->publish_prompted_at);
        $this->dashboard()->assertDontSee(self::DUE, false);
    }

    private function startPlan(?Seller $store = null): SellerSubscription
    {
        return app(ManageStoreSubscriptionAction::class)->assign($store ?? $this->store, $this->plan('Plan '.uniqid()), 'UTR-1', $this->marketplaceAdmin);
    }

    private function popup(?Seller $store = null): Testable
    {
        return Livewire::test(PublishStorePopup::class, ['storeId' => (int) ($store ?? $this->store)->id]);
    }

    private function dashboard()
    {
        return $this->get(route('seller.dashboard'))->assertOk();
    }

    private function subscriptionPage()
    {
        return $this->get(route('seller.subscription.index'))->assertOk();
    }
}
