<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;
use App\Support\BusinessName;
use App\Support\IstDate;
use App\Support\Money;
use App\WhatsApp\Messages\MessageField as Field;

/**
 * What a table booking's messages can say, field by field; blank where the
 * booking does not have it (MessageFields fills those with a plain word).
 * The restaurant reads the guest's name and number on the booking page too.
 *
 * Needs the booking's customer and seller loaded.
 */
final class TableBookingValues
{
    /** @return array<string, string> field => value */
    public static function of(TableBooking $booking, string $link): array
    {
        $total = Money::fromPaise((int) $booking->total_paise);

        return [
            Field::CustomerName->value => (string) ($booking->contact_name ?: $booking->customer?->name),
            Field::CustomerMobile->value => (string) $booking->contact_phone,
            Field::ShopName->value => (string) $booking->seller?->store_name,
            Field::ShopMobile->value => (string) $booking->seller?->phone,
            Field::BookingNo->value => (string) $booking->reference,
            Field::Date->value => IstDate::date($booking->starts_at),
            Field::Time->value => IstDate::time($booking->starts_at).' – '.IstDate::time($booking->ends_at),
            Field::Guests->value => $booking->guests.($booking->guests === 1 ? ' guest' : ' guests'),
            Field::Amount->value => $total->isZero() ? 'free' : $total->format(),
            Field::Reason->value => (string) $booking->status_reason,
            Field::CancelledBy->value => match (true) {
                $booking->status === TableBookingStatus::Rejected, $booking->cancelled_by === BookingActor::Provider => 'the restaurant',
                $booking->cancelled_by === BookingActor::Customer => 'the customer',
                $booking->cancelled_by === BookingActor::Admin => BusinessName::current(),
                default => 'the system',
            },
            Field::Link->value => $link,
        ];
    }
}
