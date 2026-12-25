<?php

declare(strict_types=1);

namespace App\Payment;

use App\Enums\BookingStatus;
use App\Enums\LodgingBookingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Models\Booking;
use App\Models\LodgingBooking;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TableBooking;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\PaymentRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use Illuminate\Support\Collection;

/**
 * What one payment reference stands for (requirements 7.1, 7.3): the store
 * orders of a checkout, one service booking, one table booking, or one stay at a
 * lodge.
 *
 * Every lookup carries the customer's id, so another customer's reference
 * finds nothing. Read fresh each time; it never remembers a status.
 */
final readonly class CustomerPayable
{
    /** @param  Collection<int, Order>  $orders */
    private function __construct(
        public string $reference,
        public int $customerId,
        public Collection $orders,
        public ?Booking $booking,
        public ?TableBooking $table,
        public ?LodgingBooking $lodging,
    ) {}

    public static function find(string $reference, int $customerId): ?self
    {
        $table = app(TableBookingRepositoryContract::class)->findByReferenceForCustomer($reference, $customerId);
        $lodging = $table === null ? app(LodgingBookingRepositoryContract::class)->findByReferenceForCustomer($reference, $customerId) : null;
        $booking = $table === null && $lodging === null ? app(BookingRepositoryContract::class)->findByReferenceForCustomer($reference, $customerId) : null;
        $orders = $table === null && $lodging === null && $booking === null
            ? app(OrderRepositoryContract::class)->ofCheckout($reference, $customerId)->toBase()
            : collect();

        return $table === null && $lodging === null && $booking === null && $orders->isEmpty()
            ? null
            : new self($reference, $customerId, $orders, $booking, $table, $lodging);
    }

    /** Something here still waits for its online payment. */
    public function isPending(): bool
    {
        return match (true) {
            $this->table !== null => $this->table->status === TableBookingStatus::PendingPayment,
            $this->lodging !== null => $this->lodging->status === LodgingBookingStatus::PendingPayment,
            $this->booking !== null => $this->booking->status === BookingStatus::PendingPayment,
            default => $this->orders->contains(fn (Order $order): bool => $order->status === OrderStatus::PendingPayment),
        };
    }

    /** The money arrived and is held, whoever reported it first: the browser, the webhook or the unpaid sweep. */
    public function isPaid(): bool
    {
        return $this->attempts()->contains(fn (Payment $payment): bool => $payment->status === PaymentStatus::Paid);
    }

    /** A gateway order opened for this and nothing else. */
    public function hasGatewayOrder(string $gatewayOrderId): bool
    {
        return $gatewayOrderId !== '' && $this->attempts()->contains(fn (Payment $payment): bool => $payment->gateway_order_id === $gatewayOrderId);
    }

    /** @return Collection<int, Payment> */
    private function attempts(): Collection
    {
        return app(PaymentRepositoryContract::class)->onlineAttemptsFor(
            $this->orders->pluck('id')->all(),
            $this->booking?->id,
            $this->table?->id,
            $this->lodging?->id,
        );
    }
}
