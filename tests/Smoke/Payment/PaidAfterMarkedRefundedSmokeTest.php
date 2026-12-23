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
use App\Models\SellerLedgerEntry;
use App\Repositories\Contracts\PaymentRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Dashboard\PendingMoney;
use Modules\Admin\Order\Livewire\OrderDetail;
use Modules\Customer\Payment\Livewire\PayNow;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * A cancelled order the admin marked refunded, and then its online payment
 * arrives: the money goes back once, in full, and the order stays Refunded.
 *
 *   php artisan test --filter=PaidAfterMarkedRefundedSmokeTest
 */
final class PaidAfterMarkedRefundedSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use PaysOrdersOnRazorpay;
    use RefreshDatabase;

    private const REFERENCE = 'CHKMARKED001';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildBasketFixture('marked-refunded');
        $this->useFakeRazorpay();
    }

    public function test_the_late_payment_is_sent_back_once_and_the_order_stays_refunded(): void
    {
        $order = $this->onlineOrder('200');
        $page = $this->openPayment();
        $this->cancelAndMarkRefunded($order);
        $events = $order->statusEvents()->count();

        // Webhook, its repeat, Razorpay's second event for the same payment, and the browser.
        $this->webhook(23000);
        $this->webhook(23000);
        $this->webhook(23000, event: 'order.paid');
        $this->confirmInBrowser($page)->assertRedirect(route('customer.order', ['id' => $order->id]));

        $this->assertSame([23000], $this->refundsSent());
        $payment = Payment::query()->sole();
        $this->assertSame([PaymentStatus::Refunded, 'rfnd_M1'], [$payment->status, $payment->gateway_refund_id]);
        $this->assertNotNull($payment->refunded_at);
        $this->assertSame('Paid after the order was cancelled.', $payment->failure_reason);

        $this->assertSame([OrderStatus::Refunded, 'No payment was taken.'], [$order->refresh()->status, $order->status_reason]);
        $this->assertSame($events, $order->statusEvents()->count());
        $this->assertSame(0, SellerLedgerEntry::query()->count());
        $this->assertSame([], $this->heldOnRefunded());

        $this->get(route('customer.order', ['id' => $order->id]))->assertOk()
            ->assertSee('Your online payment of ₹230.00 has been refunded to your original payment method.');
    }

    public function test_the_browser_first_and_the_webhook_after_it_send_one_refund(): void
    {
        $order = $this->onlineOrder('200');
        $page = $this->openPayment();
        $this->cancelAndMarkRefunded($order);

        $this->confirmInBrowser($page);
        $this->webhook(23000);

        $this->assertSame([23000], $this->refundsSent());
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->sole()->status);
        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
    }

    public function test_a_refused_refund_is_counted_as_owed_and_the_admin_can_send_it_again(): void
    {
        $order = $this->onlineOrder('200');
        $page = $this->openPayment();
        $this->cancelAndMarkRefunded($order);
        $this->assertSame([], $this->heldOnRefunded());
        $this->refundsRefused = true;

        $this->confirmInBrowser($page);

        $this->assertSame(PaymentStatus::Paid, Payment::query()->sole()->status);
        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
        $this->get(route('customer.order', ['id' => $order->id]))->assertSee('has not been refunded yet');
        $this->assertSame([1, 23000], $this->heldOnRefunded());

        // The dashboard names it and opens the list that has it.
        $this->actingAs($this->marketplaceAdmin);
        $tile = collect(app(PendingMoney::class)->tiles())->firstWhere('value', '₹230.00');
        $this->assertSame('1 paid online, not refunded', $tile['hint']);
        $this->get($tile['href'])->assertOk()->assertSee($order->order_number);

        // Refused again: nothing changes. Then accepted, and there is nothing left to press.
        $this->refundFromTheOrderPage($order);
        $this->assertSame(PaymentStatus::Paid, Payment::query()->sole()->status);
        $this->refundsRefused = false;
        $this->refundFromTheOrderPage($order);

        $payment = Payment::query()->sole();
        $this->assertSame(PaymentStatus::Refunded, $payment->status);
        $this->assertSame($this->marketplaceAdmin->name.': Trying the refund again', $payment->failure_reason);
        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
        $this->assertSame([], $this->heldOnRefunded());
        // One key for every try, so Razorpay itself can never pay it twice.
        $this->assertCount(1, array_unique($this->refundKeys()));

        Livewire::test(OrderDetail::class, ['id' => $order->id])->assertDontSee('Refund the payment…')->assertSee('Nothing left to do');
    }

    public function test_one_marked_order_of_a_shared_payment_gets_only_its_own_part_back(): void
    {
        [$kept, $marked] = [$this->onlineOrder('200'), $this->onlineOrder('350')];
        $page = $this->openPayment();
        $this->cancelAndMarkRefunded($marked);

        $this->webhook(61000);
        $this->confirmInBrowser($page)->assertRedirect(route('customer.orders'));

        $this->assertSame([38000], $this->refundsSent());
        $this->assertSame([OrderStatus::Placed, OrderStatus::Refunded], [$kept->refresh()->status, $marked->refresh()->status]);
        $this->assertSame(PaymentStatus::Paid, $kept->payments()->sole()->status);
        $this->assertSame(PaymentStatus::Refunded, $marked->payments()->sole()->status);
        $this->get(route('customer.orders'))->assertSee('1 order was cancelled before your payment arrived. ₹380.00 of your online payment has been refunded');
    }

    /** The webhook came hours late: the money was there when the admin marked it, and may have been handed back. */
    public function test_a_payment_captured_before_the_mark_is_left_for_the_admin(): void
    {
        $order = $this->onlineOrder('200');
        $this->openPayment();
        $capturedAt = now()->getTimestamp();
        $this->travel(20)->minutes();
        $this->cancelAndMarkRefunded($order);
        $this->travel(2)->hours();

        $this->webhook(23000, $capturedAt);
        $this->webhook(23000, $capturedAt);

        $this->assertSame([], $this->refundsSent());
        $this->assertSame(PaymentStatus::Paid, Payment::query()->sole()->status);
        $this->assertSame([1, 23000], $this->heldOnRefunded());

        $this->refundFromTheOrderPage($order);
        $this->assertSame([23000], $this->refundsSent());
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->sole()->status);
    }

    /** @param  list<int>  $refunds */
    #[TestWith([-1, []], 'paid before the mark: left for the admin')]
    #[TestWith([1, [38000]], 'paid after the mark: sent back')]
    public function test_the_unpaid_sweep_does_the_same_with_a_payment_nobody_reported(int $minutes, array $refunds): void
    {
        [$kept, $marked] = [$this->onlineOrder('200'), $this->onlineOrder('350')];
        $this->openPayment();
        $this->travel(5)->minutes();
        $this->cancelAndMarkRefunded($marked);
        $this->onRazorpay = [['id' => 'pay_M1', 'status' => 'captured', 'amount' => 61000, 'created_at' => now()->addMinutes($minutes)->getTimestamp()]];
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();

        app(CancelUnpaidAction::class)->run();

        $this->assertSame(OrderStatus::Placed, $kept->refresh()->status);
        $this->assertSame($refunds, $this->refundsSent());
        $this->assertSame($refunds === [] ? PaymentStatus::Paid : PaymentStatus::Refunded, $marked->payments()->sole()->status);
        $this->assertSame(OrderStatus::Refunded, $marked->refresh()->status);
    }

    public function test_a_payment_already_refunded_is_not_sent_back_again(): void
    {
        $order = $this->onlineOrder('200');
        $page = $this->openPayment();
        $this->webhook(23000);
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
        $this->cancel($order);
        $this->assertSame([23000], $this->refundsSent());

        $this->webhook(23000);
        $this->confirmInBrowser($page);

        $this->assertSame([23000], $this->refundsSent());
        $this->assertSame([PaymentStatus::Refunded, OrderStatus::Refunded], [Payment::query()->sole()->status, $order->refresh()->status]);
    }

    /** Cash a store collected and gave back is not money ZooneOne holds. */
    public function test_a_refunded_cash_order_is_not_counted_and_has_no_button(): void
    {
        $order = $this->onlineOrder('200');
        $this->cancelAndMarkRefunded($order);
        Payment::query()->create(['order_id' => $order->id, 'gateway' => Payment::COD, 'amount_paise' => 23000])
            ->forceFill(['status' => PaymentStatus::Paid->value, 'paid_at' => now()])->save();

        $this->assertSame([], $this->heldOnRefunded());
        Livewire::actingAs($this->marketplaceAdmin)->test(OrderDetail::class, ['id' => $order->id])->assertDontSee('Refund the payment…');
    }

    private function onlineOrder(string $rupees): Order
    {
        $this->actingAs($this->customer);
        $cart = $this->addToBasket($this->makePublishedItem('Pack '.$rupees.' '.uniqid(), $rupees), 1);

        return app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->makeAddress())->paidBy(PlaceOrderData::ONLINE, self::REFERENCE));
    }

    private function openPayment(): Testable
    {
        return Livewire::test(PayNow::class, ['reference' => self::REFERENCE])->call('pay')->assertDispatched('zo-pay-open');
    }

    private function cancel(Order $order): void
    {
        app(CancelOrderAction::class)->handle($order->refresh(), OrderActor::Customer, 'I ordered this by mistake.', $this->customer);
    }

    /** "Mark as refunded…" on the admin order page, pressed while no payment had arrived. */
    private function cancelAndMarkRefunded(Order $order): void
    {
        $this->cancel($order);
        Livewire::actingAs($this->marketplaceAdmin)->test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('Mark as refunded…')->call('openPanel', 'refund')
            ->set('actionReason', 'No payment was taken.')->call('refundOrder')->assertHasNoErrors();
        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
        $this->actingAs($this->customer);
    }

    private function refundFromTheOrderPage(Order $order): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('Refund the payment…')->call('openPanel', 'refund')
            ->set('actionReason', 'Trying the refund again')->call('refundOrder')->assertHasNoErrors();
    }

    /** @return array{}|array{int, int} how many refunded orders still hold money, and how much */
    private function heldOnRefunded(): array
    {
        $held = collect(app(PaymentRepositoryContract::class)->heldOnStoppedOrders())->firstWhere('status', OrderStatus::Refunded);

        return $held === null ? [] : [$held['count'], $held['amount']->toPaise()];
    }
}
