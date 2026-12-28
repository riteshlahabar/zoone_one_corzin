<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

use App\Actions\WhatsApp\QueueWhatsAppMessageAction;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;
use App\WhatsApp\Messages\MessageType;

/**
 * Which WhatsApp messages one table booking change sends, and to whom.
 *
 * Runs on the saved booking row, inside the transaction of the Action that
 * saved it, so each change queues its messages once and a rolled-back change
 * queues none. A booking with something to pay is announced only once paid
 * (pending_payment to requested reads as placed); until then, and if it is
 * cancelled unpaid, nothing is sent, as for service bookings.
 *
 * Nobody is told about their own action, except the customer's receipt that
 * a booking or a new time is waiting for the restaurant. Arrived, completed
 * and no-show send nothing, as for service bookings.
 */
final class TableBookingMessages
{
    public function __construct(private readonly QueueWhatsAppMessageAction $queue) {}

    /** @param  TableBooking  $saved  the row just saved, still holding what changed */
    public function forChange(TableBooking $saved, bool $placed): void
    {
        $change = $this->change($saved, $placed);

        if ($change === null) {
            return;
        }

        $booking = TableBooking::query()->with(['customer', 'seller.owner'])->find($saved->getKey());

        if ($booking === null) {
            return;
        }

        [$customerType, $sellerType] = $this->messagesFor($change, $booking);
        $key = "table-booking:{$booking->id}:{$change}:{$booking->starts_at?->format('YmdHi')}:{$booking->updated_at?->format('U')}";

        if ($customerType !== null) {
            $this->queue->handle(
                $customerType,
                $booking->contact_phone ?: $booking->customer?->phone,
                TableBookingValues::of($booking, MessageLinks::to('customer.table.show', ['id' => $booking->id])),
                "{$key}:customer",
                (string) $booking->reference,
            );
        }

        if ($sellerType !== null) {
            $this->queue->handle(
                $sellerType,
                $booking->seller?->phone ?: $booking->seller?->owner?->phone,
                TableBookingValues::of($booking, MessageLinks::to('seller.table-booking.show', ['id' => $booking->id])),
                "{$key}:seller",
                (string) $booking->reference,
            );
        }
    }

    /** 'placed', 'time', or the status it moved to; null when nothing worth a message changed. */
    private function change(TableBooking $saved, bool $placed): ?string
    {
        $unpaid = TableBookingStatus::PendingPayment->value;
        $was = $placed ? null : $saved->getRawOriginal('status');

        return match (true) {
            $saved->status === TableBookingStatus::PendingPayment, $was === $unpaid && $saved->status !== TableBookingStatus::Requested => null,
            $placed, $was === $unpaid => 'placed',
            $saved->wasChanged('starts_at') => 'time',
            $saved->wasChanged('status') => $saved->status?->value,
            default => null,
        };
    }

    /** @return array{0: ?MessageType, 1: ?MessageType} customer message, seller message */
    private function messagesFor(string $change, TableBooking $booking): array
    {
        return match ($change) {
            'placed' => [MessageType::TableBookingReceived, MessageType::SellerNewTableBooking],
            'time' => [MessageType::TableBookingTimeChanged, MessageType::SellerTableBookingTimeChanged],
            TableBookingStatus::Confirmed->value => [MessageType::TableBookingConfirmed, null],
            TableBookingStatus::Rejected->value => [MessageType::TableBookingRejected, null],
            TableBookingStatus::Cancelled->value => match ($booking->cancelled_by) {
                BookingActor::Customer => [null, MessageType::SellerTableBookingCancelled],
                BookingActor::Provider => [MessageType::TableBookingCancelled, null],
                default => [MessageType::TableBookingCancelled, MessageType::SellerTableBookingCancelled],
            },
            default => [null, null],
        };
    }
}
