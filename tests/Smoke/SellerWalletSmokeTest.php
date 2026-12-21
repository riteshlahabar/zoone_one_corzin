<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Wallet\RecordOrderDeliveryAction;
use App\Actions\Wallet\RecordOrderRefundAction;
use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Models\SellerBankAccount;
use App\Models\SellerLedgerEntry;
use App\Models\WithdrawalRequest;
use App\Support\Wallet\SellerWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\BankDetailsForm;
use Modules\Seller\Wallet\Livewire\WalletLedger;
use Modules\Seller\Wallet\Livewire\WithdrawalForm;
use Modules\Seller\Wallet\Livewire\WithdrawalList;
use Tests\Smoke\Concerns\BuildsAWallet;
use Tests\TestCase;

/**
 * Seller wallet: ledger postings, bank details and withdrawal requests.
 *
 *   php artisan test --filter=SellerWalletSmokeTest
 */
final class SellerWalletSmokeTest extends TestCase
{
    use BuildsAWallet, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // No IFSC lookup leaves the machine: every one ends as "could not check".
        Http::preventStrayRequests();
        $this->buildOrderFixture('smoke-seller-wallet');
    }

    public function test_the_wallet_screens_load(): void
    {
        $this->actingAs($this->owner);

        // Bank details moved to the KYC screen; the old address redirects there.
        $this->get(route('seller.wallet.bank'))->assertRedirect('/seller/kyc#bank-details');

        foreach (['seller.wallet.index', 'seller.wallet.withdrawals', 'seller.wallet.withdraw'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    /** The shared stat card (x-panel.stat-card) and its stylesheet: wallet, All Stores and dashboard. */
    public function test_the_shared_stat_card_renders_on_the_seller_screens(): void
    {
        $this->creditWallet(123456700);
        $this->actingAs($this->owner);

        $this->get(route('seller.wallet.index'))->assertOk()
            ->assertSee('assets/css/zooneone-panel.css?v=', false)
            ->assertSeeInOrder(['statcard tone-success', 'Available to withdraw', '₹12,34,567.00', 'statcard tone-warning', 'On hold', 'statcard tone-info', 'Pending payouts'], false);

        $this->get(route('seller.stores.index'))->assertOk()
            ->assertSeeInOrder(['data-stat-card', 'Wallet balance across all stores', '₹12,34,567.00'], false);

        $this->get(route('seller.dashboard'))->assertOk()
            ->assertSee('assets/css/zooneone-panel.css?v=', false)
            ->assertSeeInOrder(['data-stat-card', 'Waiting on you', 'data-stat-card', 'Trading right now', 'Earned this month'], false);
    }

    /** COD: the store holds the cash, so it owes ZooneOne the commission — once. */
    public function test_a_cod_delivery_debits_the_commission_once(): void
    {
        $order = $this->deliveredCodOrder();

        app(RecordOrderDeliveryAction::class)->handle($order);

        $entries = SellerLedgerEntry::query()->where('order_id', $order->id)->get();
        $this->assertCount(1, $entries);
        $this->assertSame(LedgerEntryType::CommissionDue, $entries[0]->type);
        $this->assertSame(LedgerDirection::Debit, $entries[0]->direction);
        $this->assertSame($order->grand_total_paise - $order->seller_payout_paise, $entries[0]->amount_paise);
        $this->assertSame($order->commission_total_paise, $entries[0]->amount_paise);

        $summary = app(SellerWallet::class)->summary((int) $this->store->id);
        $this->assertTrue($summary->hasDues());
        $this->assertSame(0, $summary->available()->toPaise());

        Livewire::actingAs($this->owner)->test(WalletLedger::class)
            ->assertSee('Dues to ZooneOne')
            ->assertSee($order->order_number);
    }

    public function test_an_online_delivery_credits_the_seller_payout(): void
    {
        $order = $this->deliveredOnlineOrder();

        $entry = SellerLedgerEntry::query()->where('order_id', $order->id)->sole();
        $this->assertSame(LedgerEntryType::OrderEarning, $entry->type);
        $this->assertSame(LedgerDirection::Credit, $entry->direction);
        $this->assertSame($order->seller_payout_paise, $entry->amount_paise);
        $this->assertSame($order->seller_payout_paise, app(SellerWallet::class)->summary((int) $this->store->id)->balance->toPaise());
    }

    public function test_bank_details_validate_per_field(): void
    {
        Livewire::actingAs($this->owner)->test(BankDetailsForm::class)
            ->set('form.account_holder', '')
            ->set('form.account_number', '12ab')
            ->set('form.account_number_confirmation', '999')
            ->set('form.ifsc', 'SBIN1234567')
            ->set('form.upi_id', 'not-a-upi')
            ->call('submit')
            ->assertHasErrors([
                'form.account_holder' => 'required',
                'form.account_number' => 'regex',
                'form.account_number_confirmation' => 'same',
                'form.ifsc' => 'regex',
                'form.upi_id' => 'regex',
            ])
            ->assertDispatched('crud-focus-invalid', field: 'account_holder');

        $this->assertSame(0, SellerBankAccount::query()->count());
    }

    public function test_bank_details_save_encrypted_and_show_masked(): void
    {
        Livewire::actingAs($this->owner)->test(BankDetailsForm::class)
            ->set('form.account_holder', 'Smoke Kitchen LLP')
            ->set('form.bank_name', 'HDFC Bank')
            ->set('form.account_number', '50100012345678')
            ->set('form.account_number_confirmation', '50100012345678')
            ->set('form.ifsc', 'hdfc0001234')
            ->set('form.branch', 'Baner, Pune')
            ->call('submit')
            ->assertHasNoErrors();

        $account = SellerBankAccount::query()->sole();
        $this->assertSame('HDFC0001234', $account->ifsc);
        $this->assertSame('Baner, Pune', $account->branch);
        $this->assertSame('XXXXXXXXXX5678', $account->masked_account_number);
        $this->assertStringNotContainsString('50100012345678', (string) $account->getRawOriginal('account_number'));

        Livewire::actingAs($this->owner)->test(BankDetailsForm::class)
            ->assertSee('XXXXXXXXXX5678')
            ->assertDontSee('50100012345678');
    }

    public function test_editing_verified_bank_details_resets_verification(): void
    {
        $this->assertTrue($this->saveBank()->isVerified());

        // Saving unchanged keeps the tick; changing the bank clears it.
        Livewire::actingAs($this->owner)->test(BankDetailsForm::class)->call('submit')->assertHasNoErrors();
        $this->assertTrue(SellerBankAccount::query()->sole()->isVerified());

        Livewire::actingAs($this->owner)->test(BankDetailsForm::class)
            ->set('form.bank_name', 'Another Bank')
            ->call('submit')
            ->assertHasNoErrors();
        $this->assertFalse(SellerBankAccount::query()->sole()->isVerified());
    }

    public function test_a_withdrawal_needs_the_minimum_and_no_more_than_available(): void
    {
        $this->saveBank();
        $this->creditWallet(80000);

        $form = Livewire::actingAs($this->owner)->test(WithdrawalForm::class);
        $form->set('form.amount_rupees', '499')->call('submit')->assertHasErrors(['form.amount_rupees' => 'min']);
        $form->set('form.amount_rupees', '800.01')->call('submit')->assertHasErrors(['form.amount_rupees' => 'max']);
        $form->set('form.amount_rupees', '600')->call('submit')->assertHasNoErrors();

        $this->assertSame(60000, WithdrawalRequest::query()->sole()->amount_paise);

        // The pending request is spoken for: only ₹200 left, below the minimum.
        $summary = app(SellerWallet::class)->summary((int) $this->store->id);
        $this->assertSame(20000, $summary->available()->toPaise());
        $this->assertFalse($summary->canWithdraw());
    }

    public function test_a_withdrawal_needs_verified_bank_details(): void
    {
        $this->saveBank(verified: false);
        $this->creditWallet(80000);

        Livewire::actingAs($this->owner)->test(WithdrawalForm::class)
            ->set('form.amount_rupees', '600')
            ->call('submit')
            ->assertHasErrors('form.amount_rupees');

        $this->assertSame(0, WithdrawalRequest::query()->count());
    }

    /** IDOR: a rival's ledger rows and requests never reach this store's screens. */
    public function test_a_seller_sees_only_its_own_ledger_and_withdrawals(): void
    {
        $rival = $this->makeRivalStore('smoke-seller-wallet');
        SellerLedgerEntry::query()->create([
            'seller_id' => $rival->id, 'type' => 'adjustment', 'direction' => 'credit',
            'amount_paise' => 777700, 'note' => 'Rival secret note',
        ]);
        WithdrawalRequest::query()->create(['seller_id' => $rival->id, 'amount_paise' => 555500]);

        Livewire::actingAs($this->owner)->test(WalletLedger::class)
            ->assertDontSee('Rival secret note')
            ->assertDontSee('7,777.00');
        Livewire::actingAs($this->owner)->test(WithdrawalList::class)->assertDontSee('5,555.00');

        $this->assertSame(0, app(SellerWallet::class)->summary((int) $this->store->id)->balance->toPaise());
    }

    /**
     * A refunded delivered order reverses its wallet entry, once. The status
     * is written directly here because the return-refund flow that moves a
     * delivered order to Refunded lives on another branch; the observer
     * reacts to the status write, whoever makes it.
     */
    public function test_a_refund_reverses_the_delivery_entry_once(): void
    {
        $cod = $this->deliveredCodOrder();
        $online = $this->deliveredOnlineOrder();

        foreach ([$cod, $online] as $order) {
            $order->forceFill(['status' => OrderStatus::Refunded->value])->save();
            app(RecordOrderRefundAction::class)->handle($order->refresh());
        }

        $codRefund = SellerLedgerEntry::query()->where('order_id', $cod->id)->where('type', 'refund')->sole();
        $this->assertSame(LedgerDirection::Credit, $codRefund->direction);
        $this->assertSame($cod->commission_total_paise, $codRefund->amount_paise);

        $onlineRefund = SellerLedgerEntry::query()->where('order_id', $online->id)->where('type', 'refund')->sole();
        $this->assertSame(LedgerDirection::Debit, $onlineRefund->direction);
        $this->assertSame($online->seller_payout_paise, $onlineRefund->amount_paise);

        $this->assertSame(0, app(SellerWallet::class)->summary((int) $this->store->id)->balance->toPaise());
    }

    /** An order refunded before delivery never touched the wallet. */
    public function test_refunding_an_undelivered_order_posts_nothing(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        $order->forceFill(['status' => OrderStatus::Refunded->value])->save();

        $this->assertSame(0, SellerLedgerEntry::query()->count());
    }

    public function test_the_ledger_exports(): void
    {
        $this->deliveredCodOrder();

        Livewire::actingAs($this->owner)->test(WalletLedger::class)
            ->call('export', 'csv')
            ->assertFileDownloaded();
    }
}
