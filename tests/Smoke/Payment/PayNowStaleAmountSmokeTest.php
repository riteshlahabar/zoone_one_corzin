<?php

declare(strict_types=1);

namespace Tests\Smoke\Payment;

use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Payment\CancelUnpaidAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Payment\Livewire\PayNow;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\TableBooking\PaysTablesOnRazorpay;
use Tests\TestCase;

/**
 * Two store orders on one Razorpay order (₹230 + ₹380), and the second is
 * cancelled before the customer pays. Pay now opens a Razorpay order for what
 * is still due; the old one can still be paid, and that money is never lost.
 *
 *   php artisan test --filter=PayNowStaleAmountSmokeTest
 */
final class PayNowStaleAmountSmokeTest extends TestCase
{
    use BuildsACustomerBasket, PaysTablesOnRazorpay, RefreshDatabase;

    private const REFERENCE = 'CHKSTALE0001';

    private const OLD = 'order_T1';

    private const NEW = 'order_T2';

    private Order $kept;

    private Order $cancelled;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildBasketFixture('stale-amount');
        $this->useFakeRazorpay();
        $this->actingAs($this->customer);
        [$this->kept, $this->cancelled] = [$this->onlineOrder('200'), $this->onlineOrder('350')];
    }

    public function test_pay_now_asks_for_exactly_what_is_still_due(): void
    {
        $this->payNow(self::OLD, 61000);
        $this->cancel($this->cancelled);

        $this->payNow(self::NEW, 23000);
        $this->payNow(self::NEW, 23000);

        $this->assertSame([61000, 23000], $this->amountsOpened(), 'Razorpay was asked for the new amount, once.');
        $this->assertSame([PaymentStatus::Failed, PaymentStatus::Created], $this->paymentsOf($this->kept));
    }

    public function test_the_same_gateway_order_is_used_again_while_nothing_changed(): void
    {
        $this->payNow(self::OLD, 61000);
        $this->payNow(self::OLD, 61000);

        $this->assertSame([61000], $this->amountsOpened());
        $this->assertSame(2, Payment::query()->where('status', PaymentStatus::Created->value)->count());
    }

    public function test_paying_the_new_one_alone_pays_the_order_and_refunds_nothing(): void
    {
        $this->replaceThePayment();
        $this->webhook(self::NEW, 'pay_New', 23000)->assertOk();

        $this->assertSame([OrderStatus::Placed, OrderStatus::Cancelled], $this->statuses());
        $this->assertSame([], $this->refunds());
    }

    public function test_the_old_one_paid_first_confirms_the_order_and_refunds_the_cancelled_part(): void
    {
        $this->replaceThePayment();
        $this->deliver(self::OLD, 'pay_Old', 61000);

        $this->assertSame([OrderStatus::Placed, OrderStatus::Refunded], $this->statuses());
        $this->assertSame(['pay_Old' => [38000]], $this->refunds());

        $this->deliver(self::NEW, 'pay_New', 23000);
        $this->deliver(self::OLD, 'pay_Old', 61000);

        $this->assertKeptPaidOnce('pay_Old');
        $this->assertSame(['pay_Old' => [38000], 'pay_New' => [23000]], $this->refunds());
    }

    public function test_the_old_one_paid_after_the_new_one_is_refunded_in_full(): void
    {
        $this->replaceThePayment();
        $this->deliver(self::NEW, 'pay_New', 23000);
        $this->deliver(self::OLD, 'pay_Old', 61000);
        $this->deliver(self::NEW, 'pay_New', 23000);

        $this->assertKeptPaidOnce('pay_New');
        $this->assertSame(OrderStatus::Refunded, $this->cancelled->refresh()->status);
        $this->assertSame(['pay_Old' => [23000, 38000]], $this->refunds());
        $this->assertSame('Already paid by another payment.', $this->kept->payments()->where('status', PaymentStatus::Refunded->value)->sole()->failure_reason);
    }

    public function test_the_old_window_left_open_still_pays_in_the_browser(): void
    {
        $oldTab = $this->payNow(self::OLD, 61000);
        $this->cancel($this->cancelled);
        $newTab = $this->payNow(self::NEW, 23000);

        $this->confirmInBrowser($oldTab, self::OLD, 'pay_Old');
        $this->assertSame([OrderStatus::Placed, OrderStatus::Refunded], $this->statuses());

        $this->confirmInBrowser($newTab, self::NEW, 'pay_New');
        $this->webhook(self::NEW, 'pay_New', 23000)->assertOk();
        $this->confirmInBrowser($newTab, self::NEW, 'pay_New');
        $this->assertKeptPaidOnce('pay_Old');
        $this->assertSame(['pay_Old' => [38000], 'pay_New' => [23000]], $this->refunds());
    }

    /** A delivered order may be refunded by the system, which would take the store's earning back. */
    public function test_an_extra_payment_on_a_delivered_order_leaves_the_order_delivered(): void
    {
        $this->replaceThePayment();
        $this->webhook(self::NEW, 'pay_New', 23000)->assertOk();
        $this->kept->refresh()->forceFill(['status' => OrderStatus::Delivered->value])->save();

        $this->deliver(self::OLD, 'pay_Old', 61000);

        $this->assertSame(OrderStatus::Delivered, $this->kept->refresh()->status);
        $this->assertSame(['pay_Old' => [23000, 38000]], $this->refunds());
    }

    public function test_paid_while_pay_now_is_opening_the_new_one_is_kept(): void
    {
        $this->payNow(self::OLD, 61000);
        $this->cancel($this->cancelled);
        $this->duringTheCallTo('/v1/orders', fn () => $this->webhook(self::OLD, 'pay_Old', 61000)->assertOk());

        $this->payNow(self::NEW, 23000);

        $this->assertKeptPaidOnce('pay_Old');
        $this->deliver(self::NEW, 'pay_New', 23000);
        $this->assertKeptPaidOnce('pay_Old');
        $this->assertSame(['pay_Old' => [38000], 'pay_New' => [23000]], $this->refunds());
    }

    public function test_a_second_notice_during_the_refund_sends_nothing_twice(): void
    {
        $this->replaceThePayment();
        $this->webhook(self::NEW, 'pay_New', 23000)->assertOk();
        $this->duringTheCallTo('/refund', fn () => $this->deliver(self::OLD, 'pay_Old', 61000));

        $this->webhook(self::OLD, 'pay_Old', 61000)->assertOk();

        $this->assertKeptPaidOnce('pay_New');
        $this->assertSame(['pay_Old' => [23000, 38000]], $this->refunds());
    }

    /** The extra payment is not the order's: cancelling meanwhile sends back the order's own as well. */
    public function test_the_order_cancelled_during_the_extra_refund_gets_both_payments_back(): void
    {
        $this->replaceThePayment();
        $this->travel(1)->minutes();
        $this->webhook(self::NEW, 'pay_New', 23000)->assertOk();
        $this->travel(1)->minutes();
        $this->duringTheCallTo('/refund', fn () => $this->cancel($this->kept));

        $this->webhook(self::OLD, 'pay_Old', 61000)->assertOk();

        $this->assertSame([OrderStatus::Refunded, OrderStatus::Refunded], $this->statuses());
        $this->assertSame([PaymentStatus::Refunded, PaymentStatus::Refunded], $this->paymentsOf($this->kept));
        $this->assertSame([23000], $this->refunds()['pay_New']);
        $this->assertSame([23000, 38000], $this->refunds()['pay_Old']);
    }

    public function test_the_unpaid_check_finds_a_payment_on_the_old_one(): void
    {
        $this->replaceThePayment();
        $this->captured[self::OLD] = ['id' => 'pay_Old', 'amount' => 61000, 'status' => 'captured'];
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();

        $this->assertSame(['cancelled' => 0, 'paid' => 1], app(CancelUnpaidAction::class)->run());
        $this->assertSame([OrderStatus::Placed, OrderStatus::Refunded], $this->statuses());
        $this->assertSame(['pay_Old' => [38000]], $this->refunds());
    }

    public function test_the_unpaid_check_finds_payments_on_both(): void
    {
        $this->replaceThePayment();
        $this->captured[self::OLD] = ['id' => 'pay_Old', 'amount' => 61000, 'status' => 'captured'];
        $this->captured[self::NEW] = ['id' => 'pay_New', 'amount' => 23000, 'status' => 'captured'];
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();

        $this->assertSame(['cancelled' => 0, 'paid' => 2], app(CancelUnpaidAction::class)->run());
        $this->assertSame([OrderStatus::Placed, OrderStatus::Refunded], $this->statuses());
        $this->assertSame(1, $this->kept->payments()->captured()->count(), 'One payment stands for it, whichever was found first.');
        $this->assertSame(61000, collect($this->refunds())->flatten()->sum());
    }

    public function test_unpaid_on_both_is_cancelled_and_whatever_is_paid_later_is_refunded(): void
    {
        $this->replaceThePayment();
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        $this->assertSame(['cancelled' => 1, 'paid' => 0], app(CancelUnpaidAction::class)->run());

        $this->deliver(self::OLD, 'pay_Old', 61000);
        $this->assertSame([OrderStatus::Refunded, OrderStatus::Refunded], $this->statuses());
        $this->deliver(self::NEW, 'pay_New', 23000);
        $this->assertSame(['pay_Old' => [23000, 38000], 'pay_New' => [23000]], $this->refunds());
    }

    public function test_a_wrong_amount_on_the_old_one_still_pays_nothing(): void
    {
        $this->replaceThePayment();
        foreach ([23000, 38000, 60999] as $amount) {
            $this->webhook(self::OLD, 'pay_Old', $amount)->assertOk();
        }

        $this->assertSame([OrderStatus::PendingPayment, OrderStatus::Cancelled], $this->statuses());
        $this->assertSame([], $this->refunds());
    }

    private function onlineOrder(string $rupees): Order
    {
        $cart = $this->addToBasket($this->makePublishedItem("Pack {$rupees}", $rupees), 1);

        return app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->makeAddress())->paidBy(PlaceOrderData::ONLINE, self::REFERENCE));
    }

    /** Presses Pay now: the window opens on this Razorpay order, for this amount. */
    private function payNow(string $gatewayOrderId, int $amountPaise): Testable
    {
        return Livewire::test(PayNow::class, ['reference' => self::REFERENCE])->call('pay')
            ->assertDispatched('zo-pay-open', fn (string $event, array $sent): bool => [$sent['options']['order_id'], $sent['options']['amount']] === [$gatewayOrderId, $amountPaise]);
    }

    private function cancel(Order $order): void
    {
        app(CancelOrderAction::class)->handle($order->refresh(), OrderActor::Customer, 'I ordered this by mistake.', $this->customer);
    }

    private function replaceThePayment(): void
    {
        $this->payNow(self::OLD, 61000);
        $this->cancel($this->cancelled);
        $this->payNow(self::NEW, 23000);
    }

    /** Razorpay sends both events, and repeats itself. */
    private function deliver(string $gatewayOrderId, string $paymentId, int $amountPaise): void
    {
        foreach (['payment.captured', 'order.paid', 'payment.captured'] as $event) {
            $this->webhook($gatewayOrderId, $paymentId, $amountPaise, $event)->assertOk();
        }
    }

    /** @return array{OrderStatus, OrderStatus} */
    private function statuses(): array
    {
        return [$this->kept->refresh()->status, $this->cancelled->refresh()->status];
    }

    /** @return list<PaymentStatus> */
    private function paymentsOf(Order $order): array
    {
        return $order->payments()->orderBy('id')->get()->pluck('status')->all();
    }

    private function assertKeptPaidOnce(string $paymentId): void
    {
        $this->assertSame(OrderStatus::Placed, $this->kept->refresh()->status);
        $this->assertSame($paymentId, $this->kept->payments()->captured()->sole()->gateway_payment_id);
        $this->assertSame(1, $this->kept->statusEvents()->where('to_status', OrderStatus::Placed->value)->count());
    }

    /** @return list<int> */
    private function amountsOpened(): array
    {
        return Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/v1/orders'))->map(fn (array $call): int => $call[0]['amount'])->values()->all();
    }

    /** @return array<string, list<int>> Razorpay payment id => every amount asked back, a repeat included */
    private function refunds(): array
    {
        return Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/refund'))
            ->groupBy(fn (array $call): string => basename(dirname($call[0]->url())))
            ->map(fn ($calls): array => $calls->map(fn (array $call): int => $call[0]['amount'])->sort()->values()->all())->all();
    }
}
