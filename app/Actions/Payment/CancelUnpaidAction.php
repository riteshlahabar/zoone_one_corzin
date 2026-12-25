<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Actions\Lodging\CancelUnpaidLodgingBookingAction;
use App\Actions\Order\CancelOrderAction;
use App\Actions\TableBooking\CancelUnpaidTableBookingAction;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Enums\LodgingBookingStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Models\Booking;
use App\Models\LodgingBooking;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TableBooking;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\Razorpay\RazorpayClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Answer 7: an online order or booking still unpaid 30 minutes after it was
 * placed is cancelled — stock and coupon go back, the slot, table or rooms are freed.
 *
 * Successful payments are never cancelled: before cancelling, Razorpay is
 * asked whether a payment was captured on the gateway order; if it was, the
 * payment is recorded instead (a lost browser callback or webhook). Every
 * attempt is asked about, a replaced one too: its gateway order is still open.
 * If Razorpay cannot be reached, the row is left for the next run.
 */
final class CancelUnpaidAction
{
    use ChangesBookingStatus;

    public const MINUTES = 30;

    /** Not paid as far as we know. Failed includes an attempt replaced by a newer one. */
    private const UNPAID = [PaymentStatus::Created->value, PaymentStatus::Failed->value];

    /** @return array{cancelled: int, paid: int} orders and bookings cancelled, payments found */
    public function run(): array
    {
        $cutoff = now()->subMinutes(self::MINUTES);
        $result = ['cancelled' => 0, 'paid' => 0];

        Order::query()->where('status', OrderStatus::PendingPayment->value)->where('created_at', '<=', $cutoff)
            ->orderBy('id')->each(function (Order $order) use (&$result): void {
                $this->sweep($order->payments()->whereIn('status', self::UNPAID)->get(), $result, function () use ($order): void {
                    app(CancelOrderAction::class)->handle($order->refresh(), OrderActor::System, 'Not paid within '.self::MINUTES.' minutes.');
                });
            });

        Booking::query()->where('status', BookingStatus::PendingPayment->value)->where('created_at', '<=', $cutoff)
            ->orderBy('id')->each(function (Booking $booking) use (&$result): void {
                $payments = Payment::query()->where('booking_id', $booking->id)->whereIn('status', self::UNPAID)->get();
                $this->sweep($payments, $result, function () use ($booking): void {
                    $this->move($booking->refresh(), BookingStatus::Cancelled, BookingActor::System, BookingEventKind::Cancelled, 'Not paid within '.self::MINUTES.' minutes.');
                });
            });

        TableBooking::query()->where('status', TableBookingStatus::PendingPayment->value)->where('created_at', '<=', $cutoff)
            ->orderBy('id')->each(function (TableBooking $booking) use (&$result): void {
                $payments = Payment::query()->where('table_booking_id', $booking->id)->whereIn('status', self::UNPAID)->get();
                $this->sweep($payments, $result, function () use ($booking): void {
                    app(CancelUnpaidTableBookingAction::class)->handle($booking->refresh(), 'Not paid within '.self::MINUTES.' minutes.');
                });
            });

        LodgingBooking::query()->where('status', LodgingBookingStatus::PendingPayment->value)->where('created_at', '<=', $cutoff)
            ->orderBy('id')->each(function (LodgingBooking $booking) use (&$result): void {
                $payments = Payment::query()->where('lodging_booking_id', $booking->id)->whereIn('status', self::UNPAID)->get();
                $this->sweep($payments, $result, function () use ($booking): void {
                    app(CancelUnpaidLodgingBookingAction::class)->handle($booking, 'Not paid within '.self::MINUTES.' minutes.');
                });
            });

        return $result;
    }

    /** @param  Collection<int, Payment>  $payments */
    private function sweep($payments, array &$result, callable $cancel): void
    {
        $before = $result['paid'];

        try {
            foreach ($payments->pluck('gateway_order_id')->filter()->unique() as $gatewayOrderId) {
                $captured = $this->capturedOnGateway($payments->firstWhere('gateway_order_id', $gatewayOrderId), (string) $gatewayOrderId);

                if ($captured !== null) {
                    app(ConfirmCheckoutPaymentAction::class)->fromGateway((string) $gatewayOrderId, $captured['id'], $captured['amount'], $captured['started_at']);
                    $result['paid']++;
                }
            }
        } catch (Throwable $e) {
            Log::warning('Unpaid sweep could not check the gateway; will retry.', ['error' => $e->getMessage()]);

            return;
        }

        if ($result['paid'] > $before) {
            return;
        }

        $cancel();
        $payments->each(fn (Payment $p) => $p->refresh()->status === PaymentStatus::Created
            ? $p->forceFill(['status' => PaymentStatus::Failed->value, 'failure_reason' => 'Not paid within '.self::MINUTES.' minutes.'])->save()
            : null);
        $result['cancelled']++;
    }

    /** @return array{id: string, amount: int, started_at: ?int}|null */
    private function capturedOnGateway(?Payment $payment, string $gatewayOrderId): ?array
    {
        if ($payment?->gateway !== RazorpayGateway::KEY) {
            return null;
        }

        return app(RazorpayClient::class)->capturedPaymentFor($gatewayOrderId);
    }
}
