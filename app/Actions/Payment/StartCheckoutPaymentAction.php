<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Enums\BookingStatus;
use App\Enums\LodgingBookingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Booking;
use App\Models\LodgingBooking;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TableBooking;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\CustomerPayable;
use App\Payment\Exceptions\GatewayRefusedException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consolidated requirements 7.1 and 7.3: one customer payment for everything
 * placed in one checkout.
 *
 * The store orders of a checkout (same checkout_reference) — or one booking —
 * get one gateway order for their total. Each order or booking keeps its own
 * payment row with its own amount, all sharing that gateway order id, so the
 * store-wise amounts, refunds and settlements stay separate and traceable.
 *
 * Opening again (a retry after a failed or abandoned attempt) reuses the open
 * gateway order while nothing has changed. Once something has, a new one is
 * opened for what is due now. The gateway keeps the old one open, so a payment
 * on it can still arrive: its rows stay, for ConfirmCheckoutPaymentAction.
 */
final class StartCheckoutPaymentAction
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    /** Whatever the customer's payment reference stands for. @return Collection<int, Payment> */
    public function forPayable(CustomerPayable $payable): Collection
    {
        return match (true) {
            $payable->table !== null => $this->forTableBooking($payable->table),
            $payable->lodging !== null => $this->forLodgingBooking($payable->lodging),
            $payable->booking !== null => $this->forBooking($payable->booking),
            default => $this->forOrders($payable->reference, $payable->customerId),
        };
    }

    /** @return Collection<int, Payment> the open payment rows, one per store order */
    public function forOrders(string $checkoutReference, int $customerId): Collection
    {
        $orders = Order::query()
            ->where('checkout_reference', $checkoutReference)
            ->where('customer_id', $customerId)
            ->where('status', OrderStatus::PendingPayment->value)
            ->orderBy('id')
            ->get();

        if ($orders->isEmpty()) {
            throw new PaymentFailedException('There is nothing left to pay for this checkout.');
        }

        return $this->open(
            $orders->map(fn (Order $o): array => ['order_id' => (int) $o->id, 'booking_id' => null, 'table_booking_id' => null, 'lodging_booking_id' => null, 'amount' => (int) $o->grand_total_paise]),
            'chk_'.$checkoutReference,
            ['kind' => 'checkout', 'reference' => $checkoutReference],
        );
    }

    /** @return Collection<int, Payment> */
    public function forBooking(Booking $booking): Collection
    {
        if ($booking->status !== BookingStatus::PendingPayment) {
            throw new PaymentFailedException('This booking is not waiting for payment.');
        }

        return $this->open(
            collect([['order_id' => null, 'booking_id' => (int) $booking->id, 'table_booking_id' => null, 'lodging_booking_id' => null, 'amount' => (int) $booking->total_paise]]),
            'bkg_'.$booking->reference,
            ['kind' => 'booking', 'reference' => (string) $booking->reference],
        );
    }

    /** A restaurant table booking: its charge, or the food ordered with it. @return Collection<int, Payment> */
    public function forTableBooking(TableBooking $booking): Collection
    {
        if ($booking->status !== TableBookingStatus::PendingPayment) {
            throw new PaymentFailedException('This table booking is not waiting for payment.');
        }

        return $this->open(
            collect([['order_id' => null, 'booking_id' => null, 'table_booking_id' => (int) $booking->id, 'lodging_booking_id' => null, 'amount' => (int) $booking->total_paise]]),
            'tbl_'.$booking->reference,
            ['kind' => 'table_booking', 'reference' => (string) $booking->reference],
        );
    }

    /** A stay at a lodge: all its rooms and nights. @return Collection<int, Payment> */
    public function forLodgingBooking(LodgingBooking $booking): Collection
    {
        if ($booking->status !== LodgingBookingStatus::PendingPayment) {
            throw new PaymentFailedException('This booking is not waiting for payment.');
        }

        return $this->open(
            collect([['order_id' => null, 'booking_id' => null, 'table_booking_id' => null, 'lodging_booking_id' => (int) $booking->id, 'amount' => (int) $booking->total_paise]]),
            'ldg_'.$booking->reference,
            ['kind' => 'lodging_booking', 'reference' => (string) $booking->reference],
        );
    }

    /**
     * @param  Collection<int, array{order_id: ?int, booking_id: ?int, table_booking_id: ?int, lodging_booking_id: ?int, amount: int}>  $payables
     * @return Collection<int, Payment>
     */
    private function open(Collection $payables, string $receipt, array $notes): Collection
    {
        $existing = Payment::query()
            ->where(fn ($q) => $q
                ->whereIn('order_id', $payables->pluck('order_id')->filter()->all())
                ->orWhereIn('booking_id', $payables->pluck('booking_id')->filter()->all())
                ->orWhereIn('table_booking_id', $payables->pluck('table_booking_id')->filter()->all())
                ->orWhereIn('lodging_booking_id', $payables->pluck('lodging_booking_id')->filter()->all()))
            ->where('status', PaymentStatus::Created->value)
            ->where('gateway', $this->gateway->key())
            ->whereNotNull('gateway_order_id')
            ->get();

        $sameGroup = $existing->pluck('gateway_order_id')->unique()->count() === 1
            && $existing->count() === $payables->count()
            && (int) $existing->sum('amount_paise') === (int) $payables->sum('amount')
            // It asks for nothing else either, such as a store order cancelled since.
            && Payment::query()->where('gateway_order_id', $existing->first()->gateway_order_id)->count() === $payables->count();

        if ($sameGroup) {
            return $existing->sortBy('id')->values();
        }

        $total = (int) $payables->sum('amount');

        try {
            $opened = $this->gateway->openOrder($total, $receipt, $notes);
        } catch (GatewayRefusedException) {
            throw new PaymentFailedException('Online payment is not available right now. Please try again in a few minutes, or choose Cash on Delivery.');
        }

        if ($opened->amountPaise !== $total) {
            throw PaymentFailedException::amountMismatch($total, $opened->amountPaise);
        }

        return DB::transaction(function () use ($existing, $payables, $opened): Collection {
            // Rows of an abandoned earlier attempt are closed, not deleted. One
            // paid while the new gateway order was being opened stays paid.
            Payment::query()->whereKey($existing->modelKeys())->where('status', PaymentStatus::Created->value)
                ->update(['status' => PaymentStatus::Failed->value, 'failure_reason' => 'Replaced by a new payment attempt.']);

            return $payables->map(fn (array $p): Payment => Payment::query()->create([
                'order_id' => $p['order_id'],
                'booking_id' => $p['booking_id'],
                'table_booking_id' => $p['table_booking_id'],
                'lodging_booking_id' => $p['lodging_booking_id'],
                'gateway' => $this->gateway->key(),
                'gateway_order_id' => $opened->gatewayOrderId,
                'amount_paise' => $p['amount'],
            ]))->values();
        });
    }
}
