<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Booking\RecordBookingPaymentAction;
use App\Actions\Lodging\RecordLodgingPaymentAction;
use App\Actions\Order\MarkOrderPlacedAction;
use App\Actions\Payment\Concerns\ChangesPaymentStatus;
use App\Actions\TableBooking\RecordTableBookingPaymentAction;
use App\Enums\BookingStatus;
use App\Enums\LodgingBookingStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Support\IstDate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The customer's one payment was captured (requirement 7.3): every store
 * order — or the booking, table booking or lodging booking — paid by that gateway
 * order is marked paid and handed to its store.
 *
 * Three ways in: the browser callback (signature checked by the gateway), the
 * Razorpay webhook (its own signature checked by the controller), and the
 * unpaid sweep asking Razorpay before it cancels (answer 7). All are
 * idempotent: a row already paid is left alone.
 *
 * A gateway order replaced by a newer one can still be paid, and counts just
 * the same. When both are paid, the second payment is refunded in full.
 *
 * An order cancelled before its capture arrived keeps the money traceable and
 * is refunded at once, store by store, also when an admin has marked it
 * refunded meanwhile.
 */
final class ConfirmCheckoutPaymentAction
{
    use ChangesPaymentStatus;

    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly MarkOrderPlacedAction $markPlaced,
    ) {}

    /** @return Collection<int, Payment> */
    public function fromCheckout(GatewayCallback $callback): Collection
    {
        $first = Payment::query()->where('gateway_order_id', $callback->gatewayOrderId)->orderBy('id')->first();

        if ($first === null || ! $this->gateway->verify($first, $callback)) {
            throw new PaymentFailedException('We could not verify this payment. If money left your account, it will be confirmed automatically within a few minutes.');
        }

        return $this->settle($callback->gatewayOrderId, $callback->gatewayPaymentId, null);
    }

    /**
     * Webhook or sweep: the gateway itself reported the capture.
     *
     * @param  int|null  $capturedAt  the earliest it can have been captured (Unix time, from the gateway)
     * @return Collection<int, Payment>
     */
    public function fromGateway(string $gatewayOrderId, string $gatewayPaymentId, int $amountPaise, ?int $capturedAt = null): Collection
    {
        return $this->settle($gatewayOrderId, $gatewayPaymentId, $amountPaise, $capturedAt);
    }

    /** @return Collection<int, Payment> */
    private function settle(string $gatewayOrderId, string $gatewayPaymentId, ?int $amountPaise, ?int $capturedAt = null): Collection
    {
        $late = collect();

        $paid = DB::transaction(function () use ($gatewayOrderId, $gatewayPaymentId, $amountPaise, &$late): Collection {
            $late = collect();
            $rows = Payment::query()
                ->where('gateway_order_id', $gatewayOrderId)
                ->whereIn('status', [PaymentStatus::Created->value, PaymentStatus::Failed->value, PaymentStatus::Paid->value])
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            if ($rows->isEmpty()) {
                Log::warning('Captured payment matched no payment rows.', ['order' => $gatewayOrderId, 'payment' => $gatewayPaymentId]);

                return collect();
            }

            if ($amountPaise !== null && $amountPaise !== (int) $rows->sum('amount_paise')) {
                Log::warning('Captured amount differs from the checkout total.', ['order' => $gatewayOrderId, 'amount' => $amountPaise]);

                return collect();
            }

            foreach ($rows as $payment) {
                if ($payment->status === PaymentStatus::Paid) {
                    continue;
                }

                $this->applyPaymentStatus($payment, PaymentStatus::Paid, [
                    'gateway_payment_id' => $gatewayPaymentId,
                    'paid_at' => IstDate::now(),
                    'failure_reason' => null,
                ]);

                // Locked, so a cancellation at this very moment is waited for and
                // seen: the money is then recorded and sent back, never lost.
                $order = $payment->order()->lockForUpdate()->first();
                $booking = $payment->booking()->lockForUpdate()->first();
                $table = $payment->tableBooking()->lockForUpdate()->first();
                $stay = $payment->lodgingBooking()->lockForUpdate()->first();

                if ($order !== null) {
                    $order->status === OrderStatus::PendingPayment
                        ? $this->markPlaced->handle($order)
                        : $late->push($payment->id);
                }

                if ($booking !== null) {
                    $booking->status === BookingStatus::PendingPayment
                        ? app(RecordBookingPaymentAction::class)->handle($booking)
                        : $late->push($payment->id);
                }

                if ($table !== null) {
                    $table->status === TableBookingStatus::PendingPayment
                        ? app(RecordTableBookingPaymentAction::class)->handle($table)
                        : $late->push($payment->id);
                }

                if ($stay !== null) {
                    $stay->status === LodgingBookingStatus::PendingPayment
                        ? app(RecordLodgingPaymentAction::class)->handle($stay)
                        : $late->push($payment->id);
                }
            }

            return $rows->map(fn (Payment $p): Payment => $p->refresh())->values();
        }, attempts: 3);

        $late = $late->reject(fn (int $id): bool => app(RefundExtraPaymentAction::class)->handle($id));

        // Paid after it was cancelled: give the money back, store by store.
        foreach ($late as $paymentId) {
            $this->refundLate((int) $paymentId, $capturedAt);
        }

        return $paid;
    }

    private function refundLate(int $paymentId, ?int $capturedAt): void
    {
        $payment = Payment::query()->with(['order', 'booking', 'tableBooking', 'lodgingBooking'])->find($paymentId);
        $which = ['order' => $payment?->order?->order_number, 'payment' => $paymentId, 'gateway_payment' => $payment?->gateway_payment_id];

        if ($this->capturedBeforeMarked($payment?->order, $capturedAt)) {
            Log::error('Late payment held, not refunded: it was captured before its order was marked refunded. Check whether it was handed back.', $which);

            return;
        }

        try {
            if ($payment?->order !== null) {
                app(RefundPaymentAction::class)->handle($payment, OrderActor::System, null, 'Paid after the order was cancelled.');
            } elseif ($payment?->booking !== null || $payment?->tableBooking !== null || $payment?->lodgingBooking !== null) {
                app(RefundBookingPaymentAction::class)->handle($payment, 'Paid after the booking was cancelled.');
            }
        } catch (Throwable $e) {
            Log::error('Late payment could not be refunded automatically.', [...$which, 'error' => $e->getMessage()]);
        }
    }

    /** Whoever marked the order refunded may have handed this money back by hand, so it stays Paid and is logged. */
    private function capturedBeforeMarked(?Order $order, ?int $capturedAt): bool
    {
        return $capturedAt !== null
            && $order?->status === OrderStatus::Refunded
            && $order->status_changed_at !== null
            && $capturedAt < $order->status_changed_at->getTimestamp();
    }
}
