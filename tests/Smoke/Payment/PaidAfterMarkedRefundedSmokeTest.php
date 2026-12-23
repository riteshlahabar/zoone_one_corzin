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
use App\Support\IstDate;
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
        $this->assertSame([], $this->errorsLogged);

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

    public function test_a_refused_refund_stays_paid_and_is_logged_and_the_admin_panel_is_as_before(): void
    {
        $order = $this->onlineOrder('200');
        $page = $this->openPayment();
        $this->cancelAndMarkRefunded($order);
        $tiles = app(PendingMoney::class)->tiles();
        $this->refundsRefused = true;

        $this->confirmInBrowser($page);

        $this->assertSame(PaymentStatus::Paid, Payment::query()->sole()->status);
        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
        $this->get(route('customer.order', ['id' => $order->id]))->assertSee('has not been refunded yet');
        $this->assertLogged($order, 'Late payment could not be refunded automatically.');

        // Same tiles, same figures, no button. The order list and the payment row still say Paid.
        $this->actingAs($this->marketplaceAdmin);
        $this->assertSame($tiles, app(PendingMoney::class)->tiles());
        $this->get(route('admin.order.index', ['f' => ['status' => 'refunded', 'payment' => 'online_paid']]))->assertOk()->assertSee($order->order_number);
        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('Nothing left to do')->assertDontSee('Refund the payment…')
            ->assertSeeInOrder(['Razorpay', '₹230.00', 'Paid', 'pay_M1', 'paid '.IstDate::dateTime(Payment::query()->sole()->paid_at)])
            ->set('actionReason', 'Pressed on an old page')->call('refundOrder');
        $this->assertSame([PaymentStatus::Paid, 1], [Payment::query()->sole()->status, count($this->refundsSent())]);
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
    public function test_a_payment_captured_before_the_mark_is_held(): void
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
        $this->assertLogged($order, 'Late payment held, not refunded: it was captured before its order was marked refunded. Check whether it was handed back.');
    }

    /** @param  list<int>  $refunds */
    #[TestWith([-1, []], 'paid before the mark: held')]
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
}
