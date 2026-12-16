<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Actions\Payout\MarkPayoutPaidAction;
use App\Actions\Wallet\RequestWithdrawalAction;
use App\Actions\Wallet\SaveBankAccountAction;
use App\Enums\LedgerEntryType;
use App\Enums\WithdrawalStatus;
use App\Models\SellerLedgerEntry;
use App\Models\WithdrawalRequest;
use App\Support\IstDate;
use App\Support\Money;
use App\Support\Wallet\SellerWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Wallet\Livewire\AdjustmentForm;
use Modules\Admin\Wallet\Livewire\BankAccountList;
use Modules\Admin\Wallet\Livewire\WithdrawalQueue;
use Tests\Smoke\Concerns\BuildsAWallet;
use Tests\TestCase;

/**
 * Admin side of seller wallets: withdrawal decisions, bank verification,
 * adjustments, and the settlement-paid ledger debit.
 *
 *   php artisan test --filter=AdminWalletSmokeTest
 */
final class AdminWalletSmokeTest extends TestCase
{
    use BuildsAWallet, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-admin-wallet');
    }

    public function test_the_screens_load_for_an_admin_only(): void
    {
        $routes = ['admin.wallet.ledger', 'admin.wallet.adjust', 'admin.wallet.withdrawals', 'admin.wallet.bank'];

        $this->actingAs($this->marketplaceAdmin);
        foreach ($routes as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->actingAs($this->owner);
        foreach ($routes as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    /** The shared stat card on the admin dashboard and beside a withdrawal being decided. */
    public function test_the_shared_stat_card_renders_on_the_admin_screens(): void
    {
        $request = $this->pendingRequest();
        $this->actingAs($this->marketplaceAdmin);

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('assets/css/zooneone-panel.css?v=', false)
            ->assertSeeInOrder(['data-stat-card', 'Total vendors', 'data-stat-card', 'Platform revenue'], false);

        Livewire::test(WithdrawalQueue::class)->call('openDecision', $request->id)
            ->assertSeeInOrder(['statcard tone-primary', 'Wallet balance', '800.00', 'statcard tone-info', 'Pending withdrawals', '600.00'], false);
    }

    public function test_approving_needs_a_reference_and_debits_the_wallet_once(): void
    {
        $request = $this->pendingRequest();

        $queue = Livewire::actingAs($this->marketplaceAdmin)->test(WithdrawalQueue::class)
            ->call('rowAction', 'view', $request->id)
            ->assertSee('123456789012');

        $queue->set('reference', '')->call('approve')
            ->assertHasErrors('reference')
            ->assertDispatched('crud-focus-invalid', field: 'reference');

        $queue->set('reference', 'UTR-55443322')->call('approve')->assertHasNoErrors();

        $request->refresh();
        $this->assertSame(WithdrawalStatus::Approved, $request->status);
        $this->assertSame('UTR-55443322', $request->reference);

        $debit = SellerLedgerEntry::query()->where('withdrawal_request_id', $request->id)->sole();
        $this->assertSame(LedgerEntryType::Withdrawal, $debit->type);
        $this->assertSame(60000, $debit->amount_paise);
        $this->assertSame(20000, app(SellerWallet::class)->summary((int) $this->store->id)->balance->toPaise());

        // A stale second click is refused and debits nothing more.
        $queue->call('openDecision', $request->id)->set('reference', 'UTR-AGAIN')->call('approve');
        $this->assertSame(1, SellerLedgerEntry::query()->where('type', 'withdrawal')->count());
    }

    public function test_approval_is_refused_once_bank_details_change(): void
    {
        $request = $this->pendingRequest();
        app(SaveBankAccountAction::class)->handle($this->store, [
            'account_holder' => 'Smoke Kitchen LLP', 'account_number' => '999988887777',
            'ifsc' => 'SBIN0001234', 'bank_name' => 'State Bank of India', 'upi_id' => null,
        ]);

        Livewire::actingAs($this->marketplaceAdmin)->test(WithdrawalQueue::class)
            ->call('openDecision', $request->id)
            ->set('reference', 'UTR-12345678')
            ->call('approve');

        $this->assertSame(WithdrawalStatus::Pending, $request->refresh()->status);
        $this->assertSame(0, SellerLedgerEntry::query()->where('type', 'withdrawal')->count());
    }

    public function test_rejecting_needs_a_reason_and_writes_no_money(): void
    {
        $request = $this->pendingRequest();

        $queue = Livewire::actingAs($this->marketplaceAdmin)->test(WithdrawalQueue::class)
            ->call('openDecision', $request->id);
        $queue->call('reject')->assertHasErrors('rejectionReason');
        $queue->set('rejectionReason', 'Clear your COD dues first')->call('reject')->assertHasNoErrors();

        $this->assertSame(WithdrawalStatus::Rejected, $request->refresh()->status);
        $this->assertSame(0, SellerLedgerEntry::query()->where('type', 'withdrawal')->count());
    }

    public function test_an_admin_verifies_bank_details_from_the_list(): void
    {
        $account = $this->saveBank(verified: false);

        Livewire::actingAs($this->marketplaceAdmin)->test(BankAccountList::class)
            ->assertSee('XXXXXXXX9012')
            ->assertDontSee('123456789012')
            ->call('rowAction', 'verify', $account->id);

        $this->assertTrue($account->refresh()->isVerified());
    }

    public function test_an_adjustment_validates_and_clears_cod_dues(): void
    {
        $order = $this->deliveredCodOrder();
        $dues = $order->commission_total_paise;

        $form = Livewire::actingAs($this->marketplaceAdmin)->test(AdjustmentForm::class);
        $form->call('submit')->assertHasErrors(['form.seller_id', 'form.amount_rupees', 'form.note']);

        $form->set('form.seller_id', (string) $this->store->id)
            ->set('form.amount_rupees', Money::fromPaise($dues)->toRupees())
            ->set('form.note', 'COD commission received in cash')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(0, app(SellerWallet::class)->summary((int) $this->store->id)->balance->toPaise());
    }

    /** A paid settlement debits its net once; a pending one blocks that money from withdrawal. */
    public function test_a_paid_settlement_debits_the_wallet_once(): void
    {
        $order = $this->deliveredOnlineOrder();
        $today = IstDate::today()->format(IstDate::INPUT_DATE);

        // Online earnings settle only once the return window has released them.
        $this->travel(3)->days();
        $this->artisan('wallet:release-holds')->assertSuccessful();

        $payout = app(BuildSettlementAction::class)->handle($this->store, SettlementPeriod::between($today, $today));

        $pending = app(SellerWallet::class)->summary((int) $this->store->id);
        $this->assertSame($order->seller_payout_paise, $pending->balance->toPaise());
        $this->assertSame(0, $pending->available()->toPaise());

        app(MarkPayoutPaidAction::class)->handle($payout, $this->marketplaceAdmin, 'NEFT-12345678');

        $entry = SellerLedgerEntry::query()->where('payout_id', $payout->id)->sole();
        $this->assertSame($payout->net_paise, $entry->amount_paise);
        $this->assertSame(0, app(SellerWallet::class)->summary((int) $this->store->id)->balance->toPaise());
    }

    private function pendingRequest(): WithdrawalRequest
    {
        $this->saveBank();
        $this->creditWallet(80000);

        return app(RequestWithdrawalAction::class)->handle($this->store, Money::fromPaise(60000), $this->owner);
    }
}
