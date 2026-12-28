<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

use App\Enums\OrderActor;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\OrderStatusEvent;
use App\Models\Payment;
use App\Support\BusinessName;
use App\Support\DeliveryText;
use App\WhatsApp\Messages\MessageField as Field;
use App\WhatsApp\Messages\ShortList;
use Illuminate\Support\Str;

/**
 * What an order's messages can say, field by field; blank where the order
 * does not have it (MessageFields fills those with a plain word).
 *
 * The store already reads the customer's name, number and address on its own
 * order page from the moment the order is placed. The customer gets only the
 * shop's public number, never its owner's.
 *
 * Needs the order's customer, seller, lines and payments loaded.
 */
final class OrderValues
{
    /** @return array<string, string> field => value */
    public static function of(Order $order, OrderStatusEvent $event, string $link): array
    {
        return [
            Field::CustomerName->value => (string) ($order->delivery_name ?: $order->customer?->name),
            Field::CustomerMobile->value => (string) $order->contact_phone,
            Field::ShopName->value => (string) $order->seller?->store_name,
            Field::ShopMobile->value => (string) $order->seller?->phone,
            Field::OrderNo->value => (string) $order->order_number,
            Field::Amount->value => $order->grandTotal()->format(),
            Field::Items->value => ShortList::of($order->lines->map(self::item(...))),
            Field::PaymentType->value => self::paymentType($order),
            Field::DeliveryType->value => $order->needsDeliveryAddress() ? 'Delivery' : DeliveryText::PICKUP,
            Field::DeliveryAddress->value => self::address($order),
            Field::Reason->value => (string) $event->reason,
            Field::CancelledBy->value => match ($event->actor) {
                OrderActor::Customer => 'the customer',
                OrderActor::Seller => 'the shop',
                OrderActor::Admin => BusinessName::current(),
                default => 'the system',
            },
            Field::Link->value => $link,
        ];
    }

    /** "2 x Rice 1 kg"; the unit is left out where the name already says it. */
    private static function item(OrderLine $line): string
    {
        $name = (string) $line->item_name;
        $unit = trim((string) $line->unit_label);
        $said = $unit === '' || str_contains(mb_strtolower($name), mb_strtolower($unit));

        return $line->quantity.' x '.Str::limit($name, 40, '…').($said ? '' : ' '.$unit);
    }

    /** An order is announced only once it is paid online or placed as cash, so its rows say which. */
    private static function paymentType(Order $order): string
    {
        $payments = $order->payments;

        return match (true) {
            $payments->isEmpty() => '',
            $payments->contains(fn (Payment $payment): bool => $payment->isOnline()) => 'Paid online',
            default => $order->needsDeliveryAddress() ? 'Cash on delivery' : 'Cash at pickup',
        };
    }

    /** A long street is shortened, so that the city and pincode fit too. */
    private static function address(Order $order): string
    {
        if (! $order->needsDeliveryAddress()) {
            return DeliveryText::PICKUP.', no address needed';
        }

        return implode(', ', array_filter([
            Str::limit((string) $order->delivery_address_line, 100, '…'),
            $order->delivery_city,
            $order->delivery_pincode,
        ]));
    }
}
