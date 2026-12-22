<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

use App\Actions\WhatsApp\QueueWhatsAppMessageAction;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind as Kind;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Support\BusinessName;
use App\Support\IstDate;
use App\WhatsApp\Messages\MessageType;

/**
 * Which WhatsApp messages one booking event sends, and to whom.
 *
 * Runs on the BookingEvent row every booking action appends inside its own
 * transaction, so each change queues its messages once, and a rolled-back
 * change queues none.
 *
 * An online booking is announced only once paid (the Paid event); until
 * then, and if it is cancelled unpaid, nothing is sent. Nobody is told about
 * their own action.
 */
final class BookingMessages
{
    public function __construct(private readonly QueueWhatsAppMessageAction $queue) {}

    public function forEvent(BookingEvent $event): void
    {
        $booking = Booking::query()->with(['customer', 'seller.owner'])->find($event->booking_id);

        if ($booking === null || ! $this->wasAnnounced($booking, $event)) {
            return;
        }

        [$customerType, $sellerType] = $this->messagesFor($event, $booking);

        if ($customerType !== null) {
            $this->queue->handle(
                $customerType,
                $booking->contact_phone ?: $booking->customer?->phone,
                $this->values($booking, $event, $customerType, (string) $booking->customer?->name,
                    MessageLinks::to('customer.booking', ['id' => $booking->id])),
                "booking-event:{$event->id}:customer",
                (string) $booking->reference,
            );
        }

        if ($sellerType !== null) {
            $this->queue->handle(
                $sellerType,
                $booking->seller?->phone ?: $booking->seller?->owner?->phone,
                $this->values($booking, $event, $sellerType, (string) $booking->seller?->store_name,
                    MessageLinks::to('seller.booking.show', ['id' => $booking->id])),
                "booking-event:{$event->id}:seller",
                (string) $booking->reference,
            );
        }
    }

    /** @return array{0: ?MessageType, 1: ?MessageType} customer message, seller message */
    private function messagesFor(BookingEvent $event, Booking $booking): array
    {
        $byCustomer = $event->actor === BookingActor::Customer;

        return match ($event->kind) {
            Kind::Placed => $booking->status === BookingStatus::PendingPayment
                ? [null, null]
                : [MessageType::BookingReceived, MessageType::SellerNewBooking],
            Kind::Paid => [MessageType::BookingReceived, MessageType::SellerNewBooking],
            Kind::Confirmed => [$byCustomer ? null : MessageType::BookingConfirmed, null],
            Kind::Declined => [MessageType::BookingDeclined, null],
            Kind::ChangeProposed => [MessageType::BookingChangeProposed, null],
            Kind::RescheduleRequested => [null, MessageType::SellerRescheduleRequest],
            Kind::RescheduleApproved => [MessageType::BookingRescheduleApproved, null],
            Kind::RescheduleDeclined => [MessageType::BookingRescheduleDeclined, null],
            Kind::Cancelled => $byCustomer
                ? [null, MessageType::SellerBookingCancelled]
                : [MessageType::BookingCancelled, MessageType::SellerBookingCancelled],
            Kind::ProviderCancelled => [MessageType::BookingCancelled, null],
            Kind::AdminCancelled => [MessageType::BookingCancelled, MessageType::SellerBookingCancelled],
            default => [null, null],
        };
    }

    /** Pay-after-service bookings are announced when placed; online ones once paid. */
    private function wasAnnounced(Booking $booking, BookingEvent $event): bool
    {
        if ($booking->payment_method !== Booking::PAY_ONLINE || in_array($event->kind, [Kind::Placed, Kind::Paid], true)) {
            return true;
        }

        return BookingEvent::query()
            ->where('booking_id', $booking->id)
            ->where('kind', Kind::Paid->value)
            ->exists();
    }

    /** @return array<string, string> */
    private function values(Booking $booking, BookingEvent $event, MessageType $type, string $name, string $link): array
    {
        $at = match ($type) {
            MessageType::BookingChangeProposed => $booking->proposed_starts_at ?? $booking->starts_at,
            MessageType::SellerRescheduleRequest => $booking->reschedule_starts_at ?? $booking->starts_at,
            default => $booking->starts_at,
        };
        $reason = match ($type) {
            MessageType::SellerRescheduleRequest => (string) $booking->reschedule_reason,
            default => (string) ($event->note ?? ''),
        };

        return [
            'name' => $name !== '' ? $name : 'there',
            'shop' => (string) $booking->seller?->store_name,
            'booking_no' => (string) $booking->reference,
            'service' => trim($booking->service_name.' — '.$booking->package_name, ' —'),
            'date' => IstDate::date($at),
            'time' => IstDate::time($at),
            'amount' => $type === MessageType::BookingChangeProposed && $booking->proposedPrice() !== null
                ? $booking->proposedPrice()->format()
                : $booking->total_label,
            'reason' => trim($reason) !== '' ? trim($reason) : 'not given',
            'by' => match ($event->actor) {
                BookingActor::Customer => 'the customer',
                BookingActor::Admin => BusinessName::current(),
                default => 'the system',
            },
            'link' => $link,
        ];
    }
}
