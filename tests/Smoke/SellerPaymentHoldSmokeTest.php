<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Actions\Refund\RejectRefundRequestAction;
use App\Actions\Wallet\RequestWithdrawalAction;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Exceptions\PayoutBlockedException;
use App\Exceptions\WalletException;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\SellerLedgerEntry;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Razorpay\RazorpayClient;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use App\Support\Wallet\SellerWallet;
use App\Support\Wallet\WalletSummary;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Refund\Livewire\RefundRequestReview;
use Modules\Customer\Order\Livewire\OrderReturns;
use Modules\Seller\Wallet\Livewire\WalletLedger;
use Tests\Smoke\Concerns\BuildsAWallet;
use Tests\TestCase;

/**
 * Online earnings are held until the return window (2 days) closes.
 *
 *   php artisan test --filter=SellerPaymentHoldSmokeTest
 */
final class SellerPaymentHoldSmokeTest extends TestCase
{
    use BuildsAWallet, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['refunds.window_days' => 2]);
        $this->buildOrderFixture('smoke-payment-hold');
    }

    public function test_an_online_delivery_is_held_until_the_window_closes(): void
    {
        $order = $this->deliveredOnlineOrder();
        $entry = $this->earning($order);

        $this->assertSame(LedgerHoldStatus::OnHold, $entry->hold_status);
        $this->assertSame(2, $entry->hold_days);
        $this->assertTrue($entry->release_at->equalTo($order->delivered_at->copy()->addDays(2)));

        $summary = $this->summary();
        $this->assertSame($order->seller_payout_paise, $summary->onHold->toPaise());
        $this->assertSame($order->seller_payout_paise, $summary->balance->toPaise());
        $this->assertSame(0, $summary->available()->toPaise());
        $this->assertFalse($summary->hasDues());

        Livewire::actingAs($this->owner)->test(WalletLedger::class)
            ->assertSee('On hold')
            ->assertSee(IstDate::dateTime($entry->release_at));
    }

    public function test_held_money_is_not_withdrawable_nor_settled(): void
    {
        $this->saveBank();
        $order = $this->deliveredOnlineOrder();

        try {
            app(RequestWithdrawalAction::class)->handle($this->store, Money::fromPaise(50000), $this->owner);
            $this->fail('A held earning must not be withdrawable.');
        } catch (WalletException) {
            // expected
        }

        $this->assertSame([], app(PayoutRepositoryContract::class)->settleableStoreOptions());
        $this->assertSame(0, $this->unsettled($order)->count());
    }

    public function test_the_command_releases_after_the_window_and_is_idempotent(): void
    {
        $order = $this->deliveredOnlineOrder();

        $this->travel(1)->days();
        $this->artisan('wallet:release-holds')->expectsOutput('0 held earning(s) released.');
        $this->assertSame(LedgerHoldStatus::OnHold, $this->earning($order)->hold_status);

        $this->travel(1)->days();
        $this->travel(1)->minutes();
        $this->artisan('wallet:release-holds')->expectsOutput('1 held earning(s) released.');
        $this->artisan('wallet:release-holds')->expectsOutput('0 held earning(s) released.');

        $this->assertSame(LedgerHoldStatus::Released, $this->earning($order)->hold_status);
        $this->assertSame(1, SellerLedgerEntry::query()->where('order_id', $order->id)->count());

        $summary = $this->summary();
        $this->assertSame(0, $summary->onHold->toPaise());
        $this->assertSame($order->seller_payout_paise, $summary->available()->toPaise());
        $this->assertSame(1, $this->unsettled($order)->count());
    }

    public function test_a_pending_refund_request_blocks_release_until_decided(): void
    {
        $order = $this->deliveredOnlineOrder();
        $request = $this->askForRefund($order);

        $this->travel(3)->days();
        $this->artisan('wallet:release-holds')->assertSuccessful();
        $this->assertSame(LedgerHoldStatus::OnHold, $this->earning($order)->hold_status);
        $this->assertSame(0, $this->unsettled($order)->count());

        app(RejectRefundRequestAction::class)->handle($request, $this->marketplaceAdmin, 'Item was fine on inspection.');
        $this->artisan('wallet:release-holds')->assertSuccessful();

        $this->assertSame(LedgerHoldStatus::Released, $this->earning($order)->hold_status);
    }

    public function test_an_approved_refund_inside_the_window_reverses_the_held_entry_once(): void
    {
        $this->useRazorpay();
        $order = $this->deliveredOnlineOrder();
        $order->capturedPayment()->firstOrFail()->forceFill(['gateway_payment_id' => 'pay_HOLD1'])->save();
        $request = $this->askForRefund($order);

        Livewire::actingAs($this->marketplaceAdmin)
            ->test(RefundRequestReview::class, ['id' => $request->id])
            ->call('openMode', 'approve')
            ->assertSee(Money::fromPaise((int) $order->grand_total_paise)->format())
            ->call('approve')
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
        $this->assertSame(LedgerHoldStatus::Reversed, $this->earning($order)->hold_status);
        $this->assertSame(1, SellerLedgerEntry::query()
            ->ofOrders($order->id)->where('type', LedgerEntryType::Refund->value)->count());

        $this->travel(3)->days();
        $this->artisan('wallet:release-holds')->expectsOutput('0 held earning(s) released.');

        $summary = $this->summary();
        $this->assertSame(0, $summary->balance->toPaise());
        $this->assertSame(0, $summary->onHold->toPaise());
        $this->assertSame(0, $summary->available()->toPaise());
    }

    public function test_cod_is_not_held_and_a_refund_reverses_the_commission(): void
    {
        $order = $this->deliveredCodOrder();
        $due = SellerLedgerEntry::query()->where('order_id', $order->id)->sole();

        $this->assertSame(LedgerEntryType::CommissionDue, $due->type);
        $this->assertNull($due->hold_status);
        $this->assertNull($due->release_at);
        $this->assertTrue($this->summary()->hasDues());
        $this->assertSame($order->commission_total_paise, $this->summary()->dues()->toPaise());

        // Inside the window the COD order is not settled either.
        $this->assertSame(0, $this->unsettled($order)->count());

        $order->forceFill(['status' => OrderStatus::Refunded->value])->save();
        $this->assertSame(0, $this->summary()->balance->toPaise());
        $this->assertFalse($this->summary()->hasDues());
    }

    /** The store holds the cash of a COD order, so no settlement ever pays it. */
    public function test_a_cod_order_is_not_settled_after_the_window_either(): void
    {
        $order = $this->deliveredCodOrder();
        $day = IstDate::today()->format(IstDate::INPUT_DATE);

        $this->travel(3)->days();
        $this->assertSame(0, $this->unsettled($order)->count());

        $this->expectException(PayoutBlockedException::class);
        app(BuildSettlementAction::class)->handle($this->store, SettlementPeriod::between($day, $day));
    }

    private function earning(Order $order): SellerLedgerEntry
    {
        return SellerLedgerEntry::query()
            ->where('order_id', $order->id)
            ->where('type', LedgerEntryType::OrderEarning->value)
            ->sole();
    }

    private function summary(): WalletSummary
    {
        return app(SellerWallet::class)->summary((int) $this->store->id);
    }

    private function unsettled(Order $order): Builder
    {
        $day = CarbonImmutable::instance($order->delivered_at);

        return app(OrderRepositoryContract::class)
            ->unsettledDeliveredQuery((int) $this->store->id, $day->startOfDay(), $day->endOfDay());
    }

    private function askForRefund(Order $order): RefundRequest
    {
        Livewire::actingAs($this->customer)
            ->test(OrderReturns::class, ['id' => $order->id])
            ->set('include.'.$order->lines()->value('id'), true)
            ->set('reason', RefundReason::Damaged->value)
            ->set('note', 'The box arrived crushed and leaking.')
            ->call('submit')
            ->assertHasNoErrors();

        return RefundRequest::query()->where('order_id', $order->id)->sole();
    }

    private function useRazorpay(): void
    {
        config([
            'payment.driver' => 'razorpay',
            'payment.razorpay.key_id' => 'rzp_test_hold',
            'payment.razorpay.key_secret' => 'hold-secret',
        ]);
        app()->forgetInstance(RazorpayClient::class);
        app()->forgetInstance(PaymentGateway::class);
        Http::fake(['api.razorpay.com/v1/payments/*/refund' => Http::response(['id' => 'rfnd_HOLD1', 'amount' => 1])]);
    }
}
