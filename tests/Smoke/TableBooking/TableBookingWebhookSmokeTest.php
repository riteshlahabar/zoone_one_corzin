<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\TableBooking\AcceptTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAction;
use App\Actions\TableBooking\RecordTableVisitAction;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Models\CartLine;
use App\Models\Payment;
use App\Models\SellerLedgerEntry;
use App\Models\TableBooking;
use App\Models\WhatsAppMessage;
use App\Payment\Razorpay\RazorpayClient;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * A table paid on Razorpay is confirmed by its webhook at once, as the
 * browser would have, when the browser never comes back.
 *
 *   php artisan test --filter=TableBookingWebhookSmokeTest
 */
final class TableBookingWebhookSmokeTest extends TestCase
{
    use PaysForTables, PaysTablesOnRazorpay, RefreshDatabase, SetsUpARestaurant;

    private const PLACED_MESSAGES = ['table_booking_received', 'seller_new_table_booking'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFakeRazorpay();
        $this->setUpRestaurant();
        $this->charge('T1', 100);
    }

    public function test_the_webhook_confirms_the_table_at_once_exactly_as_the_browser_does(): void
    {
        $byBrowser = $this->book('2026-12-22 19:00');
        $this->confirmInBrowser($this->payPage($byBrowser), $this->startPayment($byBrowser), 'pay_B1');
        $browserMessages = $this->messagesFor($byBrowser);

        $byWebhook = $this->book('2026-12-22 20:30');
        $gatewayOrderId = $this->startPayment($byWebhook);
        $this->webhook($gatewayOrderId, 'pay_W1')->assertOk();

        $this->assertSame(TableBookingStatus::Requested, $byWebhook->refresh()->status);
        $payment = $this->paymentOf($byWebhook);
        $this->assertSame([PaymentStatus::Paid, 'pay_W1', 10000], [$payment->status, $payment->gateway_payment_id, $payment->amount_paise]);
        $this->assertTrue($payment->paid_at->equalTo($this->paymentOf($byBrowser)->paid_at));
        $this->assertSame(self::PLACED_MESSAGES, $browserMessages);
        $this->assertSame($browserMessages, $this->messagesFor($byWebhook));
        $this->assertSame($byBrowser->refresh()->status, $byWebhook->status);
        $this->assertSame(2, app(TableBookingRepositoryContract::class)->sellerQuery($this->store->id)->count(), 'Both reached the restaurant.');
    }

    public function test_a_payment_without_our_notes_is_found_by_its_gateway_order(): void
    {
        $booking = $this->book('2026-12-22 19:00');
        $this->webhook($this->startPayment($booking), 'pay_N1', notes: [])->assertOk();

        $this->assertSame(TableBookingStatus::Requested, $booking->refresh()->status);
        $this->webhook('order_unknown', 'pay_N2', notes: [])->assertOk();
    }

    public function test_food_from_the_basket_leaves_it_once_the_webhook_pays(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $naan = $this->dish('Butter Naan', 60);
        app(AddToCartAction::class)->handle($this->diner, $paneer, 2);
        app(AddToCartAction::class)->handle($this->diner, $naan, 1);
        $booking = $this->bookWithFood('2026-12-22 19:00', [$paneer->id => 2], fromCart: [$paneer->id]);
        $gatewayOrderId = $this->startPayment($booking);
        $this->assertSame(2, CartLine::query()->count(), 'Unpaid: the basket stays.');

        $this->webhook($gatewayOrderId, 'pay_F1', 50000)->assertOk();
        $this->webhook($gatewayOrderId, 'pay_F1', 50000)->assertOk();

        $this->assertSame([TableBookingStatus::Requested, 50000], [$booking->refresh()->status, $this->paymentOf($booking)->amount_paise]);
        $this->assertSame($naan->id, CartLine::query()->sole()->item_id, 'Only what was bought left.');
    }

    public function test_a_bad_signature_is_refused(): void
    {
        $booking = $this->book('2026-12-22 19:00');
        $gatewayOrderId = $this->startPayment($booking);

        $this->webhook($gatewayOrderId, 'pay_W1', secret: 'forged')->assertStatus(400);
        $this->webhook($gatewayOrderId, 'pay_W1', secret: self::KEY_SECRET)->assertStatus(400);
        config(['payment.razorpay.webhook_secret' => '']);
        $this->app->forgetInstance(RazorpayClient::class);
        $this->webhook($gatewayOrderId, 'pay_W1', secret: '')->assertStatus(400);

        $this->assertStillUnpaid($booking);
    }

    public function test_a_wrong_amount_is_refused_and_the_right_one_still_confirms(): void
    {
        $booking = $this->book('2026-12-22 19:00');
        $gatewayOrderId = $this->startPayment($booking);

        foreach ([100, 9999, 10001, 0] as $amount) {
            $this->webhook($gatewayOrderId, 'pay_W1', $amount)->assertOk();
            $this->assertStillUnpaid($booking);
        }
        $this->webhook('order_unknown', 'pay_W1')->assertOk();
        $this->assertStillUnpaid($booking);

        $this->webhook($gatewayOrderId, 'pay_W1')->assertOk();
        $this->assertSame(TableBookingStatus::Requested, $booking->refresh()->status);
    }

    public function test_repeat_deliveries_change_nothing_and_the_restaurant_earns_once(): void
    {
        $booking = $this->book('2026-12-21 12:00');
        $gatewayOrderId = $this->startPayment($booking);
        $this->webhook($gatewayOrderId, 'pay_W1')->assertOk();
        $before = $this->snapshot($booking);

        $this->travel(2)->minutes();
        $this->webhook($gatewayOrderId, 'pay_W1')->assertOk();
        $this->webhook($gatewayOrderId, 'pay_W1', event: 'order.paid')->assertOk();
        $this->assertSame($before, $this->snapshot($booking));

        app(AcceptTableBookingAction::class)->handle($booking->refresh());
        $this->webhook($gatewayOrderId, 'pay_W1')->assertOk();
        $this->assertSame(TableBookingStatus::Confirmed, $booking->refresh()->status, 'Not put back to waiting.');

        $this->travelTo($this->at('2026-12-21 12:05'));
        app(RecordTableVisitAction::class)->handle($booking, TableBookingStatus::Arrived);
        app(RecordTableVisitAction::class)->handle($booking->refresh(), TableBookingStatus::Completed);
        $this->webhook($gatewayOrderId, 'pay_W1')->assertOk();

        $this->assertSame(TableBookingStatus::Completed, $booking->refresh()->status);
        $this->assertSame(9000, SellerLedgerEntry::query()->sole()->amount_paise, '₹100 less 10% commission, once.');
        $this->assertSame([...self::PLACED_MESSAGES, 'table_booking_confirmed'], $this->messagesFor($booking));
        $this->assertSame(0, $this->refundsSent());
    }

    public function test_the_browser_first_and_the_webhook_after_it(): void
    {
        $booking = $this->book('2026-12-22 19:00');
        $page = $this->payPage($booking);
        $gatewayOrderId = $this->startPayment($booking);

        $this->confirmInBrowser($page, $gatewayOrderId, 'pay_X1');
        $this->assertSame(TableBookingStatus::Requested, $booking->refresh()->status);
        $before = $this->snapshot($booking);

        $this->travel(1)->minutes();
        $this->webhook($gatewayOrderId, 'pay_X1')->assertOk();

        $this->assertSame($before, $this->snapshot($booking));
        $this->assertSame(self::PLACED_MESSAGES, $this->messagesFor($booking));
        $this->assertSame(0, $this->refundsSent());
    }

    public function test_the_webhook_first_and_the_browser_after_it(): void
    {
        $booking = $this->book('2026-12-22 19:00');
        $page = $this->payPage($booking);
        $gatewayOrderId = $this->startPayment($booking);

        $this->webhook($gatewayOrderId, 'pay_X1')->assertOk();
        $before = $this->snapshot($booking);

        $this->travel(1)->minutes();
        $this->confirmInBrowser($page, $gatewayOrderId, 'pay_X1');

        $this->assertSame('Payment received. Your booking was sent to the restaurant to accept.', session('table_booking_done'));
        $this->assertSame($before, $this->snapshot($booking));
        $this->assertSame(self::PLACED_MESSAGES, $this->messagesFor($booking));
        $this->assertSame(0, $this->refundsSent());
    }

    public function test_paid_after_the_customer_cancelled_is_refunded_once(): void
    {
        $booking = $this->book('2026-12-22 19:00');
        $gatewayOrderId = $this->startPayment($booking);
        app(CancelTableBookingAction::class)->handle($booking->refresh());

        $this->webhook($gatewayOrderId, 'pay_L1')->assertOk();
        $this->webhook($gatewayOrderId, 'pay_L1')->assertOk();
        $this->webhook($gatewayOrderId, 'pay_L1', event: 'order.paid')->assertOk();

        $this->assertRefundedInFull($booking, 'pay_L1');
    }

    public function test_paid_after_the_unpaid_check_freed_the_table_is_refunded_and_the_next_party_keeps_it(): void
    {
        $booking = $this->book('2026-12-22 19:00');
        $gatewayOrderId = $this->startPayment($booking);
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        app(CancelUnpaidAction::class)->run();
        $this->assertSame([TableBookingStatus::Cancelled, PaymentStatus::Failed], [$booking->refresh()->status, $this->paymentOf($booking)->status]);

        $next = $this->book('2026-12-22 19:00', diner: $this->person('Ravi'));
        $this->assertSame('T1', $next->table_name);
        $this->webhook($this->startPayment($next), 'pay_N1')->assertOk();

        $this->webhook($gatewayOrderId, 'pay_L1')->assertOk();
        $this->webhook($gatewayOrderId, 'pay_L1')->assertOk();

        $this->assertRefundedInFull($booking, 'pay_L1');
        $this->assertSame([TableBookingStatus::Requested, PaymentStatus::Paid], [$next->refresh()->status, $this->paymentOf($next)->status]);
    }

    private function paymentOf(TableBooking $booking): Payment
    {
        return Payment::query()->where('table_booking_id', $booking->id)->sole();
    }

    /** @return list<string> */
    private function messagesFor(TableBooking $booking): array
    {
        return WhatsAppMessage::query()->where('reference', $booking->reference)->orderBy('id')->pluck('message_type')->all();
    }

    /** @return array<int, mixed> everything a second notice could wrongly touch */
    private function snapshot(TableBooking $booking): array
    {
        return [$booking->refresh()->getAttributes(), $this->paymentOf($booking)->getAttributes(), $this->messagesFor($booking), SellerLedgerEntry::query()->count()];
    }

    private function assertStillUnpaid(TableBooking $booking): void
    {
        $this->assertSame(TableBookingStatus::PendingPayment, $booking->refresh()->status);
        $this->assertSame([PaymentStatus::Created, null], [$this->paymentOf($booking)->status, $this->paymentOf($booking)->gateway_payment_id]);
        $this->assertSame([], $this->messagesFor($booking));
    }

    private function assertRefundedInFull(TableBooking $booking, string $paymentId): void
    {
        $payment = $this->paymentOf($booking);
        $this->assertSame(TableBookingStatus::Cancelled, $booking->refresh()->status, 'It does not come back.');
        $this->assertSame([PaymentStatus::Refunded, $paymentId, 'rfnd_1'], [$payment->status, $payment->gateway_payment_id, $payment->gateway_refund_id]);
        $this->assertSame(1, $this->refundsSent(), 'Sent back once, however often Razorpay repeats.');
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), "/payments/{$paymentId}/refund") && $request['amount'] === 10000);
        $this->assertSame([], $this->messagesFor($booking), 'Never announced as a booking.');
        $this->assertSame(0, SellerLedgerEntry::query()->count());
    }
}
