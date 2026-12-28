<?php

declare(strict_types=1);

namespace App\WhatsApp\Messages;

use App\WhatsApp\Messages\MessageField as Field;

/**
 * Which fields each message can fill, and what became of the old names.
 *
 * {name}, {shop} and {by} were offered before the fields had clear names, and
 * {name} was the customer in one message and the shop in the next. They are
 * not offered any more, but a text saved with them still sends what it always
 * did: each is read as the field it stood for in that message.
 */
final class MessageFields
{
    /** @return list<Field> in the order the admin sees them */
    public static function for(MessageType $type): array
    {
        return [
            Field::CustomerName, Field::CustomerMobile, Field::ShopName, Field::ShopMobile,
            ...self::details($type),
            ...self::ending($type),
            Field::Link,
        ];
    }

    /** @return list<string> every name a text may use, the old ones included */
    public static function accepted(MessageType $type): array
    {
        return [
            ...array_map(fn (Field $field): string => $field->value, self::for($type)),
            ...array_keys(self::oldNames($type)),
        ];
    }

    /** The text with every old name replaced by the field it stands for. */
    public static function withNewNames(MessageType $type, string $text): string
    {
        $new = [];

        foreach (self::oldNames($type) as $old => $field) {
            $new['{'.$old.'}'] = $field->code();
        }

        return strtr($text, $new);
    }

    /**
     * The values of this message's fields and no others, each with something
     * to read in it.
     *
     * @param  array<string, string>  $values  field => value
     * @return array<string, string>
     */
    public static function complete(MessageType $type, array $values): array
    {
        $complete = [];

        foreach (self::for($type) as $field) {
            $value = MessageText::oneLine((string) ($values[$field->value] ?? ''));
            $complete[$field->value] = $value !== '' ? $value : $field->whenMissing($type);
        }

        return $complete;
    }

    /** @return array<string, string> made-up values for the preview, under the old names too */
    public static function samples(MessageType $type): array
    {
        $samples = [];

        foreach (self::for($type) as $field) {
            $samples[$field->value] = $field->sample($type);
        }

        foreach (self::oldNames($type) as $old => $field) {
            $samples[$old] = $field->sample($type);
        }

        return $samples;
    }

    /** The field most likely meant by a name this message does not have, if one is close. */
    public static function closest(MessageType $type, string $wrong): ?Field
    {
        $typed = self::plain($wrong);
        $best = null;
        $bestDistance = PHP_INT_MAX;

        foreach (self::for($type) as $field) {
            foreach ([$field->value, self::plain($field->label())] as $name) {
                $distance = strlen($typed) >= 4 && str_contains($name, $typed) ? 1 : levenshtein($typed, $name);

                if ($distance < $bestDistance && $distance <= intdiv(strlen($name), 3)) {
                    [$best, $bestDistance] = [$field, $distance];
                }
            }
        }

        return $best;
    }

    /** @return list<Field> */
    private static function details(MessageType $type): array
    {
        return match ($type->subject()) {
            MessageType::ORDER => [
                Field::OrderNo, Field::Amount, Field::Items, Field::PaymentType, Field::DeliveryType,
                // Collected from the shop, so there is never an address.
                ...($type === MessageType::OrderReadyForPickup ? [] : [Field::DeliveryAddress]),
            ],
            MessageType::TABLE => [Field::BookingNo, Field::Date, Field::Time, Field::Guests, Field::Amount],
            default => [Field::BookingNo, Field::Service, Field::Date, Field::Time, Field::Amount],
        };
    }

    /** @return list<Field> why it ended, and who ended it */
    private static function ending(MessageType $type): array
    {
        return match ($type) {
            MessageType::OrderRejected, MessageType::OrderCancelled, MessageType::SellerOrderCancelled,
            MessageType::BookingDeclined, MessageType::BookingCancelled, MessageType::SellerBookingCancelled,
            MessageType::TableBookingRejected, MessageType::TableBookingCancelled,
            MessageType::SellerTableBookingCancelled => [Field::Reason, Field::CancelledBy],
            // The booking stands: only its new time was asked for or refused.
            MessageType::BookingRescheduleDeclined, MessageType::SellerRescheduleRequest => [Field::Reason],
            default => [],
        };
    }

    /** @return array<string, Field> old name => the field it stood for in this message */
    private static function oldNames(MessageType $type): array
    {
        return [
            'name' => $type->audience() === 'seller' ? Field::ShopName : Field::CustomerName,
            'shop' => Field::ShopName,
            ...(in_array(Field::CancelledBy, self::ending($type), true) ? ['by' => Field::CancelledBy] : []),
        ];
    }

    /** "Order Number" and "order-number" both read as order_number. */
    private static function plain(string $name): string
    {
        return (string) preg_replace('/[\s-]+/', '_', strtolower(trim($name)));
    }
}
