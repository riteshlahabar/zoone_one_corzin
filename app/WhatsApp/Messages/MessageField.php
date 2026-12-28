<?php

declare(strict_types=1);

namespace App\WhatsApp\Messages;

use App\Support\BusinessName;
use App\Support\DeliveryText;

/**
 * One thing a message text can fill in. The value is what the admin writes
 * between { }, and it means the same in every message. MessageFields says
 * which message has which.
 */
enum MessageField: string
{
    case CustomerName = 'customer_name';
    case CustomerMobile = 'customer_mobile';
    case ShopName = 'shop_name';
    case ShopMobile = 'shop_mobile';
    case OrderNo = 'order_no';
    case Items = 'items';
    case PaymentType = 'payment_type';
    case DeliveryType = 'delivery_type';
    case DeliveryAddress = 'delivery_address';
    case BookingNo = 'booking_no';
    case Service = 'service';
    case Date = 'date';
    case Time = 'time';
    case Guests = 'guests';
    case Amount = 'amount';
    case Reason = 'reason';
    case CancelledBy = 'cancelled_by';
    case Link = 'link';

    /** As the admin reads it on the button. */
    public function label(): string
    {
        return match ($this) {
            self::CustomerName => 'Customer name',
            self::CustomerMobile => 'Customer mobile',
            self::ShopName => 'Shop name',
            self::ShopMobile => 'Shop mobile',
            self::OrderNo => 'Order number',
            self::Items => 'Items',
            self::PaymentType => 'Payment type',
            self::DeliveryType => 'Delivery or pickup',
            self::DeliveryAddress => 'Delivery address',
            self::BookingNo => 'Booking number',
            self::Service => 'Service',
            self::Date => 'Date',
            self::Time => 'Time',
            self::Guests => 'Guests',
            self::Amount => 'Amount',
            self::Reason => 'Reason',
            self::CancelledBy => 'Cancelled by',
            self::Link => 'Link',
        };
    }

    /** As it is written in a text: {customer_name}. */
    public function code(): string
    {
        return '{'.$this->value.'}';
    }

    /** What is sent when the order or booking does not have it, so a text never shows a gap. */
    public function whenMissing(MessageType $type): string
    {
        return match ($this) {
            self::CustomerName => $type->audience() === 'seller' ? 'a customer' : 'there',
            self::ShopName => 'the shop',
            self::Service => 'the service',
            self::CancelledBy => 'the system',
            self::Link => '',
            default => 'not given',
        };
    }

    /** Made-up value for the preview on the admin page. */
    public function sample(MessageType $type): string
    {
        $isTable = $type->subject() === MessageType::TABLE;

        return match ($this) {
            self::CustomerName => 'Asha Patil',
            self::CustomerMobile => '9800000001',
            self::ShopName => $isTable ? 'Spice Garden' : 'Fresh Mart',
            self::ShopMobile => '9800000002',
            self::OrderNo => 'ZO-261228-7KM4QX',
            self::Items => '2 x Rice 1 kg, 1 x Oil 1 litre and 3 more',
            self::PaymentType => 'Cash on delivery',
            self::DeliveryType => $type === MessageType::OrderReadyForPickup ? DeliveryText::PICKUP : 'Delivery',
            self::DeliveryAddress => '14 Market Lane, Pune, 411001',
            self::BookingNo => $isTable ? 'ZTB-261228-4HT8WN' : 'ZSV-261228-9RD2VC',
            self::Service => 'Home Cleaning — Basic, Sofa Cleaning — Small',
            self::Date => '30/12/2026',
            self::Time => $isTable ? '07:00 PM – 08:00 PM' : '10:30 AM',
            self::Guests => '4 guests',
            self::Amount => "\u{20B9}640.00",
            self::Reason => 'Change of plan',
            self::CancelledBy => $type->audience() === 'seller' ? 'the customer' : BusinessName::current(),
            self::Link => rtrim((string) config('app.url'), '/').($type->audience() === 'seller' ? '/seller' : '').match ($type->subject()) {
                MessageType::ORDER => '/orders/125',
                MessageType::TABLE => '/table-bookings/125',
                default => '/bookings/125',
            },
        };
    }
}
