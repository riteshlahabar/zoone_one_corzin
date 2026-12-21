<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Subscription\ActivateSubscriptionAction;
use App\Actions\Subscription\AutoRenewAction;
use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\ManageStoreSubscriptionAction;
use App\Actions\Subscription\RenewSubscriptionAction;
use App\Actions\Subscription\RequestSubscriptionAction;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Actions\Subscription\SubscriptionLifecycleAction;
use App\Enums\ItemStatus;
use App\Enums\SubscriptionState;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Mail\SubscriptionExpiringMail;
use App\Models\Category;
use App\Models\Item;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\SubscriptionGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Modules\Admin\Subscription\Livewire\SellerSubscriptionReview;
use Modules\Admin\Subscription\Livewire\SubscriptionPlanForm;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Subscription\Livewire\SubscriptionPlans;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Seller subscription plans: admin writes plans, a seller is asked for one
 * when publishing, a paid plan waits for an admin's payment check, and a free
 * plan starts at once but only once.
 *
 *   php artisan test --testsuite=Smoke --filter=SubscriptionSmokeTest
 */
final class SubscriptionSmokeTest extends TestCase
{
    use BuildsASellerCatalog, RefreshDatabase;
    use MakesSubcategories;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-subscription');
    }

    private function plan(string $name = 'Starter', string $price = '499', int $days = 30, bool $active = true): SubscriptionPlan
    {
        return app(SaveSubscriptionPlanAction::class)->handle(SubscriptionPlanData::fromArray([
            'name' => $name, 'price_rupees' => $price, 'duration_months' => max(1, (int) round($days / 30)), 'is_active' => $active,
        ]));
    }

    public function test_admin_screens_load_and_are_admin_only(): void
    {
        $plan = $this->plan();
        $request = app(RequestSubscriptionAction::class)->handle($this->store, $plan, 'UTR123456', $this->owner);

        $urls = [
            route('admin.subscription.index'),
            route('admin.subscription.plan.index'),
            route('admin.subscription.plan.create'),
            route('admin.subscription.plan.edit', ['id' => $plan->id]),
            route('admin.subscription.show', ['id' => $request->id]),
        ];

        foreach ($urls as $url) {
            $this->actingAs($this->marketplaceAdmin)->get($url)->assertOk();
        }

        auth()->logout();
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        foreach ($urls as $url) {
            $this->actingAs($this->owner)->get($url)->assertForbidden();
        }
    }

    public function test_a_plan_form_validates_each_field_and_stores_paise(): void
    {
        Livewire::actingAs($this->marketplaceAdmin)
            ->test(SubscriptionPlanForm::class)
            ->set('form.duration_months', '')
            ->call('submit')
            ->assertHasErrors(['form.name' => 'required', 'form.price_rupees' => 'required', 'form.duration_months' => 'required']);

        Livewire::actingAs($this->marketplaceAdmin)
            ->test(SubscriptionPlanForm::class)
            ->set('form.name', 'Growth')
            ->set('form.price_rupees', '999.50')
            ->set('form.duration_months', '3')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.subscription.plan.index'));

        $this->assertSame(99950, SubscriptionPlan::query()->where('name', 'Growth')->sole()->price_paise);
    }

    public function test_with_no_plans_offered_publishing_is_not_gated(): void
    {
        $this->assertTrue(app(SubscriptionGate::class)->allowsPublishing((int) $this->store->id));
    }

    /** Requirement 12: creating a listing never asks for a plan; the plan is checked when the store is published. */
    public function test_creating_a_listing_without_a_plan_is_not_blocked(): void
    {
        $this->plan();

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', 'Paneer tikka')
            ->set('form.unit_quantity', '250')->set('form.selling_unit_id', $this->unitId('g'))
            ->set('form.price_rupees', '180')
            ->set('form.stock_qty', '5')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(ItemStatus::PendingReview, Item::query()->where('name', 'Paneer tikka')->firstOrFail()->status);
    }

    public function test_a_paid_plan_needs_a_reference_then_an_admin_activates_it(): void
    {
        $plan = $this->plan();

        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('choose', $plan->id)
            ->call('subscribe')
            ->assertHasErrors(['paymentReference' => 'required']);

        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('choose', $plan->id)
            ->set('paymentReference', '<script>')
            ->call('subscribe')
            ->assertHasErrors(['paymentReference' => 'regex']);

        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('choose', $plan->id)
            ->set('paymentReference', 'UTR 4123456789')
            ->call('subscribe')
            ->assertHasNoErrors();

        $request = SellerSubscription::query()->sole();
        $this->assertSame(SubscriptionStatus::Pending, $request->status);
        $this->assertSame(49900, $request->price_paise);
        $this->assertFalse(app(SubscriptionGate::class)->allowsPublishing((int) $this->store->id));

        // A second request while one waits is refused.
        $this->expectExceptionOnSecondRequest($plan);

        Livewire::actingAs($this->marketplaceAdmin)
            ->test(SellerSubscriptionReview::class, ['id' => $request->id])
            ->call('activate');

        $request->refresh();
        $this->assertSame(SubscriptionState::Running, $request->state);
        // Requirement 6.4: plans run in months.
        $this->assertTrue($request->ends_at->equalTo($request->starts_at->copy()->addMonthsNoOverflow(1)));
        $this->assertTrue(app(SubscriptionGate::class)->allowsPublishing((int) $this->store->id));
    }

    private function expectExceptionOnSecondRequest(SubscriptionPlan $plan): void
    {
        try {
            app(RequestSubscriptionAction::class)->handle($this->store, $plan, 'UTR999999', $this->owner);
            $this->fail('A second open request was accepted.');
        } catch (SubscriptionBlockedException) {
            $this->assertSame(1, SellerSubscription::query()->count());
        }
    }

    public function test_a_free_plan_starts_at_once_but_only_once(): void
    {
        $free = $this->plan('Trial', '0', 14);

        $first = app(RequestSubscriptionAction::class)->handle($this->store, $free, null, $this->owner);
        $this->assertSame(SubscriptionState::Running, $first->state);

        $this->expectException(SubscriptionBlockedException::class);
        app(RequestSubscriptionAction::class)->handle($this->store, $free, null, $this->owner);
    }

    public function test_a_renewal_is_queued_behind_the_running_period(): void
    {
        $plan = $this->plan();
        $first = app(RequestSubscriptionAction::class)->handle($this->store, $plan, 'UTR111111', $this->owner);
        $first = app(ActivateSubscriptionAction::class)->handle($first, $this->marketplaceAdmin);

        $second = app(RequestSubscriptionAction::class)->handle($this->store, $plan, 'UTR222222', $this->owner);
        $second = app(ActivateSubscriptionAction::class)->handle($second, $this->marketplaceAdmin);

        $this->assertTrue($second->starts_at->equalTo($first->ends_at));
        $this->assertSame(SubscriptionState::Scheduled, $second->state);
    }

    public function test_a_retired_plan_cannot_be_chosen_or_bought(): void
    {
        $retired = $this->plan('Old', '199', 30, false);

        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('choose', $retired->id)
            ->assertSet('selectedPlanId', null)
            ->set('selectedPlanId', $retired->id)
            ->call('subscribe');

        $this->assertSame(0, SellerSubscription::query()->count());
    }

    public function test_rejecting_needs_a_reason_and_is_final(): void
    {
        $request = app(RequestSubscriptionAction::class)->handle($this->store, $this->plan(), 'UTR333333', $this->owner);

        Livewire::actingAs($this->marketplaceAdmin)
            ->test(SellerSubscriptionReview::class, ['id' => $request->id])
            ->call('askReject')
            ->call('reject')
            ->assertHasErrors(['note' => 'required'])
            ->set('note', 'No payment found under this reference.')
            ->call('reject');

        $this->assertSame(SubscriptionStatus::Rejected, $request->refresh()->status);

        $this->expectException(SubscriptionBlockedException::class);
        app(ActivateSubscriptionAction::class)->handle($request, $this->marketplaceAdmin);
    }

    public function test_the_seller_screen_needs_an_approved_seller(): void
    {
        $this->get(route('seller.subscription.index'))->assertRedirect(route('seller.login'));
        $this->actingAs($this->customer)->get(route('seller.subscription.index'))->assertRedirect(route('seller.login'));
    }

    private function running(SubscriptionPlan $plan, int $endsInDays): SellerSubscription
    {
        $s = app(ManageStoreSubscriptionAction::class)
            ->assign($this->store, $plan, 'UTR-TEST-1', $this->marketplaceAdmin);
        $s->forceFill(['starts_at' => now()->subDays(20), 'ends_at' => now()->addDays($endsInDays)])->save();

        return $s->refresh();
    }

    /** Requirements 6.2–6.3: the revenue model decides whether a plan and a commission apply. */
    public function test_each_revenue_model_decides_plan_and_commission(): void
    {
        $this->plan();
        $gate = fn () => new SubscriptionGate(app(SubscriptionRepositoryContract::class));
        $this->assertFalse($gate()->allowsPublishing((int) $this->store->id), 'Subscription + Commission needs a plan');

        $this->store->forceFill(['revenue_model' => 'commission_only'])->save();
        $this->assertTrue($gate()->allowsPublishing((int) $this->store->id), 'Commission only needs no plan');

        // Point 71: no subscription record for a Commission-only store.
        try {
            app(RequestSubscriptionAction::class)->handle($this->store->refresh(), $this->plan('Any plan'), 'UTR123456', $this->owner);
            $this->fail('A Commission-only store cannot request a plan.');
        } catch (SubscriptionBlockedException) {
            $this->assertSame(0, SellerSubscription::query()->where('seller_id', $this->store->id)->count());
        }

        $this->store->forceFill(['revenue_model' => 'subscription_only'])->save();
        $this->assertFalse($gate()->allowsPublishing((int) $this->store->id));
        $rate = app(SellerRepositoryContract::class)->commissionWithSource($this->store->refresh());
        $this->assertSame(0, (int) $rate['slab']->rate_bps);
        $this->assertSame('Subscription only (0%)', $rate['source']);
    }

    /** Requirements 6.4–6.8: admin assigns (months, manual payment), extends and cancels. */
    public function test_admin_assigns_extends_and_cancels_a_store_subscription(): void
    {
        $plan = $this->plan('Quarterly', '1200', 90);
        $this->assertSame(3, (int) $plan->duration_months);

        $s = app(ManageStoreSubscriptionAction::class)->assign($this->store, $plan, 'UTR998877', $this->marketplaceAdmin);
        $this->assertSame(SubscriptionStatus::Active, $s->status);
        $this->assertSame('UTR998877', $s->payment_reference);
        $this->assertTrue($s->ends_at->equalTo($s->starts_at->copy()->addMonthsNoOverflow(3)));

        $before = $s->ends_at->copy();
        $s = app(ManageStoreSubscriptionAction::class)->extend($s, 2, 'UTR112233', $this->marketplaceAdmin);
        $this->assertTrue($s->ends_at->equalTo($before->copy()->addMonthsNoOverflow(2)));

        $s = app(ManageStoreSubscriptionAction::class)->cancel($s, 'Paid by mistake', $this->marketplaceAdmin);
        $this->assertSame(SubscriptionStatus::Cancelled, $s->status);
        $this->assertNull(app(SubscriptionRepositoryContract::class)->runningFor((int) $this->store->id));
    }

    /** Requirement 6.5 / answer 3: a plan linked to other categories is not offered to this store. */
    public function test_a_plan_is_offered_by_the_stores_main_category(): void
    {
        $plan = $this->plan('Other category plan');
        $other = Category::query()->create(['business_type' => 'product', 'name' => 'Toys', 'slug' => 'toys', 'sort_order' => 5, 'is_active' => true]);
        $plan->categories()->sync([$other->id]);

        $this->assertNull(app(SubscriptionRepositoryContract::class)->findActivePlan($plan->id, (int) $this->store->category_id, false));
        // No plan is offered for this store's category, so it is not asked for one.
        $this->assertTrue((new SubscriptionGate(app(SubscriptionRepositoryContract::class)))->allowsPublishing((int) $this->store->id));
        $this->expectException(SubscriptionBlockedException::class);
        app(RequestSubscriptionAction::class)->handle($this->store, $plan, 'UTR123456', $this->owner);
    }

    /** Requirements 6.13–6.16: one reminder 7 days before; unpublished only after the grace period. */
    public function test_reminder_then_grace_period_then_unpublish(): void
    {
        Mail::fake();
        $s = $this->running($this->plan(), 5);
        $this->store->refresh()->forceFill(['is_published' => true])->save();
        $life = app(SubscriptionLifecycleAction::class);

        $this->assertSame(1, $life->remind());
        $this->assertSame(0, $life->remind(), 'sent once');
        Mail::assertSent(SubscriptionExpiringMail::class, 1);

        $s->forceFill(['ends_at' => now()->subDays(2)])->save();
        $this->assertSame(0, $life->enforce(), 'inside the 3-day grace period');
        $this->assertTrue((bool) $this->store->refresh()->is_published);

        $s->forceFill(['ends_at' => now()->subDays(4)])->save();
        $this->assertSame(1, (new SubscriptionLifecycleAction(new SubscriptionGate(app(SubscriptionRepositoryContract::class))))->enforce());
        $this->assertFalse((bool) $this->store->refresh()->is_published);
    }

    /** Requirements 6.9–6.12: renewal needs consent; the simulated gateway renews the next period. */
    public function test_automatic_renewal_needs_consent_and_renews_the_next_period(): void
    {
        config(['payment.driver' => 'simulated']);
        $s = $this->running($this->plan(), 1);
        $action = app(AutoRenewAction::class);

        try {
            $action->enable($s, false, $this->owner);
            $this->fail('Consent is required.');
        } catch (SubscriptionBlockedException) {
        }

        $this->assertNull($action->enable($s, true, $this->owner));
        $this->assertTrue((bool) $s->refresh()->auto_renew);
        $this->assertNotNull($s->auto_renew_consented_at);

        $this->assertSame(1, app(RenewSubscriptionAction::class)->runSimulated());
        $next = SellerSubscription::query()->where('seller_id', $this->store->id)->latest('id')->first();
        $this->assertTrue($next->starts_at->equalTo($s->ends_at));
        $this->assertTrue((bool) $next->auto_renew);
        $this->assertSame(0, app(RenewSubscriptionAction::class)->runSimulated(), 'renewed once');
    }
}
