<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Coupon\DeactivateCouponAction;
use App\Actions\Seller\RecordSellerEventAction;
use App\Actions\Subscription\ActivateSubscriptionAction;
use App\Actions\Subscription\RejectSubscriptionAction;
use App\Actions\Wallet\ApproveWithdrawalAction;
use App\Actions\Wallet\PostLedgerAdjustmentAction;
use App\Actions\Wallet\RejectWithdrawalAction;
use App\Actions\Wallet\SaveBankAccountAction;
use App\Actions\Wallet\VerifyBankAccountAction;
use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Enums\UserRole;
use App\Exceptions\SubscriptionBlockedException;
use App\Exceptions\WalletException;
use App\Models\Seller;
use App\Models\SellerAccountEvent;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerAccountHistory;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * Seller account history — money, subscription and coupon hooks, the admin
 * History table (admin only, one seller only) and the backfill migration.
 */
final class SellerAccountHistoryScreenSmokeTest extends TestCase
{
    use BuildsASellerStore, MakesCoupons, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-history-screen');
        $this->admin = User::query()->create([
            'name' => 'Ledger Admin', 'email' => 'history-screen-admin@zooneone.test',
            'password' => 'password', 'role' => UserRole::Admin, 'is_active' => true,
        ]);
    }

    public function test_bank_verify_and_withdrawal_decisions_each_write_one_event(): void
    {
        $account = app(SaveBankAccountAction::class)->handle($this->store, [
            'account_holder' => 'Smoke Kitchen LLP', 'account_number' => '123456789012',
            'ifsc' => 'SBIN0001234', 'bank_name' => 'State Bank of India', 'upi_id' => null,
        ]);

        // Refused (not an admin): nothing recorded.
        $this->assertRefused(fn () => app(VerifyBankAccountAction::class)->handle($account, $this->owner));
        $this->assertSame(1, $this->events());

        app(VerifyBankAccountAction::class)->handle($account, $this->admin);
        $this->assertLatest(SellerEvent::BankVerified, SellerEventActor::Admin);

        $first = WithdrawalRequest::query()->create(['seller_id' => $this->store->id, 'amount_paise' => 60000]);
        app(ApproveWithdrawalAction::class)->handle($first, $this->admin, 'UTR998877');
        $this->assertLatest(SellerEvent::WithdrawalApproved, SellerEventActor::Admin);
        $this->assertRefused(fn () => app(ApproveWithdrawalAction::class)->handle($first, $this->admin, 'UTR998877'));

        $second = WithdrawalRequest::query()->create(['seller_id' => $this->store->id, 'amount_paise' => 70000]);
        app(RejectWithdrawalAction::class)->handle($second, $this->admin, 'Bank name mismatch');
        $this->assertSame('Bank name mismatch', $this->assertLatest(SellerEvent::WithdrawalRejected, SellerEventActor::Admin)->reason);

        $this->assertSame(4, $this->events());
    }

    public function test_wallet_adjustment_writes_one_event_and_a_refusal_none(): void
    {
        $adjust = fn (string $note) => app(PostLedgerAdjustmentAction::class)->handle(
            $this->store, LedgerEntryType::Adjustment, LedgerDirection::Credit, Money::fromPaise(25000), $note, $this->admin,
        );

        $this->assertRefused(fn () => $adjust('  '));
        $adjust('COD commission handed over');

        $event = $this->assertLatest(SellerEvent::WalletAdjusted, SellerEventActor::Admin);
        $this->assertSame('COD commission handed over', $event->reason);
        $this->assertSame(2, $this->events());
    }

    public function test_subscription_decisions_and_coupon_block_each_write_one_event(): void
    {
        $plan = SubscriptionPlan::query()->create(['name' => 'Starter', 'price_paise' => 49900, 'duration_days' => 30]);

        $paid = SellerSubscription::query()->create([
            'seller_id' => $this->store->id, 'subscription_plan_id' => $plan->id, 'plan_name' => 'Starter', 'price_paise' => 49900, 'duration_days' => 30,
        ]);
        app(ActivateSubscriptionAction::class)->handle($paid, $this->admin);
        $this->assertLatest(SellerEvent::SubscriptionActivated, SellerEventActor::Admin);

        $online = SellerSubscription::query()->create([
            'seller_id' => $this->store->id, 'subscription_plan_id' => $plan->id, 'plan_name' => 'Growth', 'price_paise' => 99900, 'duration_days' => 30,
        ]);
        app(ActivateSubscriptionAction::class)->handle($online, null);
        $this->assertLatest(SellerEvent::SubscriptionActivated, SellerEventActor::System);

        $late = SellerSubscription::query()->create([
            'seller_id' => $this->store->id, 'subscription_plan_id' => $plan->id, 'plan_name' => 'Starter', 'price_paise' => 49900, 'duration_days' => 30,
        ]);
        app(RejectSubscriptionAction::class)->handle($late, 'Payment never arrived', $this->admin);
        $this->assertLatest(SellerEvent::SubscriptionRejected, SellerEventActor::Admin);

        $coupon = $this->makeCoupon();
        $this->assertRefused(fn () => app(DeactivateCouponAction::class)->handle($coupon, $this->owner));
        app(DeactivateCouponAction::class)->handle($coupon, $this->admin);
        $this->assertSame('SAVE10', $this->assertLatest(SellerEvent::CouponDeactivated, SellerEventActor::Admin)->meta['coupon']);

        $this->assertSame(5, $this->events());
    }

    public function test_history_renders_for_admin_scoped_to_one_seller(): void
    {
        $rival = Seller::query()->create([
            'user_id' => $this->admin->id, 'super_category_id' => $this->vertical->id, 'store_name' => 'Rival Store',
            'slug' => 'rival-store', 'phone' => '9900110033', 'address_line' => '2 Road', 'city' => 'Pune',
            'state' => 'Maharashtra', 'pincode' => '411001', 'lat' => '18.52', 'lng' => '73.85',
        ]);
        app(RecordSellerEventAction::class)->handle((int) $rival->id, SellerEvent::Suspended, $this->admin, 'Rival secret reason');
        app(RecordSellerEventAction::class)->handle((int) $this->store->id, SellerEvent::Suspended, $this->admin, 'Own visible reason');

        $this->actingAs($this->admin)->get(route('admin.seller.review', ['id' => $this->store->id]))
            ->assertOk()->assertSee('History')->assertSee('Own visible reason')->assertDontSee('Rival secret reason');

        Livewire::actingAs($this->admin)->test(SellerAccountHistory::class, ['sellerId' => $this->store->id])
            ->assertSee('Smoke Admin')
            ->set('filters.event', SellerEvent::Suspended->value)
            ->assertSee('Own visible reason')->assertDontSee('Rival secret reason')
            ->assertSet('sellerId', (int) $this->store->id);
    }

    public function test_non_admins_are_refused(): void
    {
        $this->actingAs($this->owner)->get(route('admin.seller.review', ['id' => $this->store->id]))->assertForbidden();

        Livewire::actingAs($this->owner)
            ->test(SellerAccountHistory::class, ['sellerId' => $this->store->id])
            ->assertForbidden();
    }

    public function test_history_exports_in_every_format(): void
    {
        $screen = Livewire::actingAs($this->admin)->test(SellerAccountHistory::class, ['sellerId' => $this->store->id]);

        foreach (['csv', 'xlsx', 'xls'] as $format) {
            $screen->call('export', $format)->assertFileDownloaded();
        }
    }

    public function test_backfill_migration_creates_registered_and_approval_events(): void
    {
        DB::table('seller_account_events')->delete();

        (require base_path('database/migrations/2026_12_12_100002_backfill_seller_account_events.php'))->up();

        $events = SellerAccountEvent::query()->orderBy('id')->get();
        $this->assertSame([SellerEvent::Registered, SellerEvent::Approved], $events->pluck('event')->all());
        $this->assertSame(SellerEventActor::Seller, $events[0]->actor_type);
        $this->assertSame((int) $this->owner->id, (int) $events[0]->actor_user_id);
        $this->assertTrue($events[1]->meta['backfilled']);
        $this->assertSame('Backfilled from existing records', $events[1]->details);
    }

    private function events(): int
    {
        return SellerAccountEvent::query()->count();
    }

    private function assertLatest(SellerEvent $event, SellerEventActor $actor): SellerAccountEvent
    {
        $latest = SellerAccountEvent::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame($event, $latest->event);
        $this->assertSame($actor, $latest->actor_type);
        $this->assertSame((int) $this->store->id, (int) $latest->seller_id);

        return $latest;
    }

    private function assertRefused(callable $attempt): void
    {
        $before = $this->events();

        try {
            $attempt();
            $this->fail('The action should have been refused.');
        } catch (WalletException|AuthorizationException|SubscriptionBlockedException) {
            $this->assertSame($before, $this->events());
        }
    }
}
