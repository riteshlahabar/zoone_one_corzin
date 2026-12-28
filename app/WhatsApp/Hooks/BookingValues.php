<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

use App\Enums\BookingActor;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\BookingService;
use App\Support\BusinessName;
use App\Support\IstDate;
use App\WhatsApp\Messages\MessageField as Field;
use App\WhatsApp\Messages\MessageType;
use App\WhatsApp\Messages\ShortList;

/**
 * What a service booking's messages can say, field by field; blank where the
 * booking does not have it (MessageFields fills those with a plain word).
 * The provider reads the customer's name and number on the booking page too.
 *
 * Needs the booking's customer, seller and services loaded.
 */
final class BookingValues
{
    /** @return array<string, string> field => value */
    public static function of(Booking $booking, BookingEvent $event, MessageType $type, string $link): array
    {
        $at = match ($type) {
            MessageType::BookingChangeProposed => $booking->proposed_starts_at ?? $booking->starts_at,
            MessageType::SellerRescheduleRequest => $booking->reschedule_starts_at ?? $booking->starts_at,
            default => $booking->starts_at,
        };

        return [
            Field::CustomerName->value => (string) $booking->customer?->name,
            Field::CustomerMobile->value => (string) $booking->contact_phone,
            Field::ShopName->value => (string) $booking->seller?->store_name,
            Field::ShopMobile->value => (string) $booking->seller?->phone,
            Field::BookingNo->value => (string) $booking->reference,
            Field::Service->value => self::services($booking),
            Field::Date->value => IstDate::date($at),
            Field::Time->value => IstDate::time($at),
            Field::Amount->value => $type === MessageType::BookingChangeProposed && $booking->proposedPrice() !== null
                ? $booking->proposedPrice()->format()
                : (string) $booking->total_label,
            Field::Reason->value => (string) ($type === MessageType::SellerRescheduleRequest ? $booking->reschedule_reason : $event->note),
            Field::CancelledBy->value => match ($event->actor) {
                BookingActor::Customer => 'the customer',
                BookingActor::Provider => 'the provider',
                BookingActor::Admin => BusinessName::current(),
                default => 'the system',
            },
            Field::Link->value => $link,
        ];
    }

    /** "Home Cleaning — Basic", or each of several with its own package. */
    private static function services(Booking $booking): string
    {
        return $booking->hasSeveralServices()
            ? ShortList::of($booking->services->map(fn (BookingService $line): string => self::service($line->service_name, $line->package_name)))
            : self::service($booking->service_name, $booking->package_name);
    }

    private static function service(?string $service, ?string $package): string
    {
        return implode(' — ', array_filter([trim((string) $service), trim((string) $package)]));
    }
}
