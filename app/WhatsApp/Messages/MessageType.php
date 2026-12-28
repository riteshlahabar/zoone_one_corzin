<?php

declare(strict_types=1);

namespace App\WhatsApp\Messages;

/**
 * Every WhatsApp message the platform sends about an order, a booking or a
 * table booking. Each is switchable and its text editable on the admin page;
 * the table holds only what the admin changed, so a new case here works with
 * no migration. A new message needs a case with a label, an audience, a
 * subject and a default text, and a hook that calls QueueWhatsAppMessage.
 * MessageFields says what each text can fill in.
 */
enum MessageType: string
{
    case OrderPlaced = 'order_placed';
    case OrderAccepted = 'order_accepted';
    case OrderRejected = 'order_rejected';
    case OrderReadyForPickup = 'order_ready_for_pickup';
    case OrderOutForDelivery = 'order_out_for_delivery';
    case OrderDelivered = 'order_delivered';
    case OrderCancelled = 'order_cancelled';
    case OrderRefunded = 'order_refunded';
    case BookingReceived = 'booking_received';
    case BookingConfirmed = 'booking_confirmed';
    case BookingDeclined = 'booking_declined';
    case BookingChangeProposed = 'booking_change_proposed';
    case BookingRescheduleApproved = 'booking_reschedule_approved';
    case BookingRescheduleDeclined = 'booking_reschedule_declined';
    case BookingCancelled = 'booking_cancelled';
    case TableBookingReceived = 'table_booking_received';
    case TableBookingConfirmed = 'table_booking_confirmed';
    case TableBookingRejected = 'table_booking_rejected';
    case TableBookingTimeChanged = 'table_booking_time_changed';
    case TableBookingCancelled = 'table_booking_cancelled';
    case SellerNewOrder = 'seller_new_order';
    case SellerOrderCancelled = 'seller_order_cancelled';
    case SellerNewBooking = 'seller_new_booking';
    case SellerRescheduleRequest = 'seller_reschedule_request';
    case SellerBookingCancelled = 'seller_booking_cancelled';
    case SellerNewTableBooking = 'seller_new_table_booking';
    case SellerTableBookingTimeChanged = 'seller_table_booking_time_changed';
    case SellerTableBookingCancelled = 'seller_table_booking_cancelled';

    public const MAX_LENGTH = 700;

    /** The three things a message can be about: subject(). */
    public const ORDER = 'order';

    public const BOOKING = 'booking';

    public const TABLE = 'table';

    public function label(): string
    {
        return match ($this) {
            self::OrderPlaced => 'Order placed',
            self::OrderAccepted => 'Order accepted',
            self::OrderRejected => 'Order rejected',
            self::OrderReadyForPickup => 'Order ready for pickup',
            self::OrderOutForDelivery => 'Order out for delivery',
            self::OrderDelivered => 'Order delivered',
            self::OrderCancelled => 'Order cancelled',
            self::OrderRefunded => 'Order refunded',
            self::BookingReceived => 'Booking received',
            self::BookingConfirmed => 'Booking confirmed',
            self::BookingDeclined => 'Booking declined',
            self::BookingChangeProposed => 'New time or price proposed',
            self::BookingRescheduleApproved => 'Reschedule approved',
            self::BookingRescheduleDeclined => 'Reschedule declined',
            self::BookingCancelled => 'Booking cancelled',
            self::TableBookingReceived => 'Table booking received',
            self::TableBookingConfirmed => 'Table booking accepted',
            self::TableBookingRejected => 'Table booking not accepted',
            self::TableBookingTimeChanged => 'Table booking time changed',
            self::TableBookingCancelled => 'Table booking cancelled',
            self::SellerNewOrder => 'New order',
            self::SellerOrderCancelled => 'Order cancelled',
            self::SellerNewBooking => 'New booking',
            self::SellerRescheduleRequest => 'Reschedule request',
            self::SellerBookingCancelled => 'Booking cancelled',
            self::SellerNewTableBooking => 'New table booking',
            self::SellerTableBookingTimeChanged => 'Table booking time changed',
            self::SellerTableBookingCancelled => 'Table booking cancelled',
        };
    }

    /** 'customer' or 'seller': who reads it. */
    public function audience(): string
    {
        return str_starts_with($this->value, 'seller_') ? 'seller' : 'customer';
    }

    /** ORDER, BOOKING (a service) or TABLE: what the message is about. */
    public function subject(): string
    {
        return match (true) {
            str_contains($this->value, 'table_booking') => self::TABLE,
            str_contains($this->value, 'order') => self::ORDER,
            default => self::BOOKING,
        };
    }

    public function defaultText(): string
    {
        return match ($this) {
            self::OrderPlaced => 'Hi {customer_name}, your order {order_no} at {shop_name} is placed. Total {amount}. Track it here: {link}',
            self::OrderAccepted => 'Hi {customer_name}, {shop_name} accepted your order {order_no}. Track it here: {link}',
            self::OrderRejected => 'Hi {customer_name}, sorry, {shop_name} could not take your order {order_no}. Reason: {reason}. Details: {link}',
            self::OrderReadyForPickup => 'Hi {customer_name}, your order {order_no} is ready for pickup at {shop_name}. Details: {link}',
            self::OrderOutForDelivery => 'Hi {customer_name}, your order {order_no} from {shop_name} is out for delivery. Track it here: {link}',
            self::OrderDelivered => 'Hi {customer_name}, your order {order_no} from {shop_name} is delivered. Please rate it here: {link}',
            self::OrderCancelled => 'Hi {customer_name}, your order {order_no} at {shop_name} was cancelled. Reason: {reason}. Details: {link}',
            self::OrderRefunded => 'Hi {customer_name}, the refund for your order {order_no} at {shop_name} is done. Details: {link}',
            self::BookingReceived => 'Hi {customer_name}, your booking {booking_no} for {service} at {shop_name} on {date} at {time} is received. The provider will confirm soon. Details: {link}',
            self::BookingConfirmed => 'Hi {customer_name}, {shop_name} confirmed your booking {booking_no} for {service} on {date} at {time}. Details: {link}',
            self::BookingDeclined => 'Hi {customer_name}, sorry, {shop_name} could not take your booking {booking_no}. Reason: {reason}. Details: {link}',
            self::BookingChangeProposed => 'Hi {customer_name}, {shop_name} proposed {date} at {time}, {amount} for your booking {booking_no}. Please accept or decline here: {link}',
            self::BookingRescheduleApproved => 'Hi {customer_name}, {shop_name} moved your booking {booking_no} to {date} at {time}. Details: {link}',
            self::BookingRescheduleDeclined => 'Hi {customer_name}, {shop_name} could not move your booking {booking_no}. It stays on {date} at {time}. Reason: {reason}. Details: {link}',
            self::BookingCancelled => 'Hi {customer_name}, your booking {booking_no} at {shop_name} was cancelled. Reason: {reason}. Details: {link}',
            self::TableBookingReceived => 'Hi {customer_name}, your table booking {booking_no} at {shop_name} for {guests} on {date}, {time} is received. The table is held for you; the restaurant will accept it soon. Details: {link}',
            self::TableBookingConfirmed => 'Hi {customer_name}, {shop_name} accepted your table booking {booking_no} for {guests} on {date}, {time}. Please arrive on time. Details: {link}',
            self::TableBookingRejected => 'Hi {customer_name}, sorry, {shop_name} could not take your table booking {booking_no} for {date}, {time}. Reason: {reason}. Details: {link}',
            self::TableBookingTimeChanged => 'Hi {customer_name}, your table booking {booking_no} at {shop_name} is moved to {date}, {time} for {guests}. The restaurant will accept it again soon. Details: {link}',
            self::TableBookingCancelled => 'Hi {customer_name}, your table booking {booking_no} at {shop_name} on {date}, {time} was cancelled by {cancelled_by}. Reason: {reason}. Details: {link}',
            self::SellerNewOrder => 'New order {order_no} from {customer_name}. Total {amount}. Open it here: {link}',
            self::SellerOrderCancelled => 'Order {order_no} from {customer_name} at {shop_name} was cancelled by {cancelled_by}. Reason: {reason}. Details: {link}',
            self::SellerNewBooking => 'New booking {booking_no} from {customer_name} at {shop_name}: {service} on {date} at {time}. Open it here: {link}',
            self::SellerRescheduleRequest => 'Booking {booking_no}: {customer_name} asks to move it to {date} at {time}. Reason: {reason}. Answer here: {link}',
            self::SellerBookingCancelled => 'Booking {booking_no} from {customer_name} at {shop_name} on {date} at {time} was cancelled by {cancelled_by}. Reason: {reason}. Details: {link}',
            self::SellerNewTableBooking => 'New table booking {booking_no} from {customer_name} at {shop_name}: {guests} on {date}, {time}. Please accept or reject it here: {link}',
            self::SellerTableBookingTimeChanged => 'Table booking {booking_no}: {customer_name} moved it to {date}, {time} for {guests}. Please accept or reject it again here: {link}',
            self::SellerTableBookingCancelled => 'Table booking {booking_no} from {customer_name} at {shop_name} on {date}, {time} was cancelled by {cancelled_by}. Reason: {reason}. Details: {link}',
        };
    }
}
