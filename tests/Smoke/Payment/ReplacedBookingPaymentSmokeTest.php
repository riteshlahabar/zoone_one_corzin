<?php

declare(strict_types=1);

namespace Tests\Smoke\Payment;

use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\TableBooking;
use BackedEnum;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\TableBooking\PaysForTables;
use Tests\Smoke\TableBooking\PaysTablesOnRazorpay;
use Tests\Smoke\TableBooking\SetsUpARestaurant;
use Tests\TestCase;

/**
 * Bookings, tables and tables with food: Pay now pressed in two tabs at once
 * opens two Razorpay orders, and the next press replaces both by a third.
 * Whichever is paid counts, and whatever is paid on top goes back in full.
 *
 *   php artisan test --filter=ReplacedBookingPaymentSmokeTest
 */
final class ReplacedBookingPaymentSmokeTest extends TestCase
{
    use BuildsAServiceProvider, PaysForBookingsOnline, PaysForTables, PaysTablesOnRazorpay, RefreshDatabase, SetsBookingRules, SetsUpARestaurant {
        PaysForTables::useSimulatedGateway insteadof PaysForBookingsOnline;
    }

    /** @return array<string, array{string}> */
    public static function kinds(): array
    {
        return ['service booking' => ['service'], 'table' => ['table'], 'table with food' => ['food']];
    }

    #[DataProvider('kinds')]
    public function test_a_replaced_payment_still_counts_and_the_second_one_goes_back(string $kind): void
    {
        [$booking, $amount] = $this->replaced($kind);

        $this->deliver('order_T1', 'pay_Old', $amount);
        $this->assertPaidBy($booking, 'pay_Old');
        $this->assertSame(0, $this->refundsSent());

        $this->deliver('order_T3', 'pay_New', $amount);
        $this->deliver('order_T1', 'pay_Old', $amount);

        $this->assertPaidBy($booking, 'pay_Old');
        $this->assertRefundedOnce('pay_New', $amount);
    }

    #[DataProvider('kinds')]
    public function test_the_replaced_one_paid_after_the_new_one_goes_back(string $kind): void
    {
        [$booking, $amount] = $this->replaced($kind);

        $this->deliver('order_T3', 'pay_New', $amount);
        $this->deliver('order_T2', 'pay_Old', $amount);

        $this->assertPaidBy($booking, 'pay_New');
        $this->assertRefundedOnce('pay_Old', $amount);
    }

    #[DataProvider('kinds')]
    public function test_the_unpaid_check_asks_about_the_replaced_ones_too(string $kind): void
    {
        [$booking, $amount] = $this->replaced($kind);
        $this->captured['order_T2'] = ['id' => 'pay_Old', 'amount' => $amount, 'status' => 'captured'];
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();

        $this->assertSame(['cancelled' => 0, 'paid' => 1], app(CancelUnpaidAction::class)->run());
        $this->assertPaidBy($booking, 'pay_Old');
        $this->assertSame(0, $this->refundsSent());
    }

    /** @return array{Booking|TableBooking, int} three Razorpay orders opened, order_T3 the one now in use */
    private function replaced(string $kind): array
    {
        if ($kind === 'service') {
            $this->buildServiceProvider('replaced');
            $booking = $this->unpaidOnlineBooking();
            $this->useFakeRazorpay();
            $open = fn (): string => (string) app(StartCheckoutPaymentAction::class)->forBooking($booking->refresh())->first()->gateway_order_id;
        } else {
            $this->useFakeRazorpay();
            $this->setUpRestaurant();
            $this->charge('T1', 100);
            $booking = $kind === 'food' ? $this->bookWithFood('2026-12-22 19:00', [$this->dish('Paneer Tikka', 250)->id => 2]) : $this->book('2026-12-22 19:00');
            $open = fn (): string => $this->startPayment($booking);
        }

        $this->pressTwiceAtOnce($open);
        $this->assertSame('order_T3', $open());
        $this->assertSame('order_T3', $open(), 'Nothing changed since, so it is used again.');
        $this->assertSame(3, Payment::query()->count());

        return [$booking, (int) $booking->refresh()->total_paise];
    }

    private function pressTwiceAtOnce(Closure $open): void
    {
        $this->duringTheCallTo('/v1/orders', $open);
        $open();
        $this->assertSame(2, Payment::query()->where('status', PaymentStatus::Created->value)->count());
    }

    private function deliver(string $gatewayOrderId, string $paymentId, int $amount): void
    {
        foreach (['payment.captured', 'order.paid'] as $event) {
            $this->webhook($gatewayOrderId, $paymentId, $amount, $event)->assertOk();
        }
    }

    private function assertPaidBy(Booking|TableBooking $booking, string $paymentId): void
    {
        $this->assertSame($this->paidStatus($booking), $booking->refresh()->status);
        $this->assertSame($paymentId, Payment::query()->captured()->sole()->gateway_payment_id);
    }

    private function paidStatus(Booking|TableBooking $booking): BackedEnum
    {
        return $booking instanceof Booking ? BookingStatus::AwaitingProvider : TableBookingStatus::Requested;
    }

    private function assertRefundedOnce(string $paymentId, int $amount): void
    {
        $this->assertSame(1, $this->refundsSent());
        $extra = Payment::query()->where('status', PaymentStatus::Refunded->value)->sole();
        $this->assertSame([$paymentId, $amount, 'Already paid by another payment.'], [$extra->gateway_payment_id, $extra->amount_paise, $extra->failure_reason]);
    }
}
