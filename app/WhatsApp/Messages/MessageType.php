<?php

declare(strict_types=1);

namespace App\WhatsApp\Messages;

/**
 * Every WhatsApp message the platform sends about an order, a booking or a
 * table booking. Each is switchable and its text editable on the admin page;
 * the table holds only what the admin changed, so a new case here works with
 * no migration. A new message needs a case with a label, an audience,
 * placeholders and a default text, and a hook that calls QueueWhatsAppMessage.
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

    /** @return list<string> placeholders this text may use, without braces */
    public function placeholders(): array
    {
        $order = ['name', 'shop', 'order_no', 'amount', 'link'];
        $booking = ['name', 'shop', 'booking_no', 'service', 'date', 'time', 'amount', 'link'];
        $table = ['name', 'shop', 'booking_no', 'date', 'time', 'guests', 'link'];

        return match ($this) {
            self::OrderRejected, self::OrderCancelled => [...$order, 'reason'],
            self::SellerOrderCancelled => [...$order, 'by', 'reason'],
            self::BookingDeclined, self::BookingRescheduleDeclined, self::BookingCancelled,
            self::SellerRescheduleRequest => [...$booking, 'reason'],
            self::SellerBookingCancelled => [...$booking, 'by', 'reason'],
            self::TableBookingRejected => [...$table, 'reason'],
            self::TableBookingCancelled, self::SellerTableBookingCancelled => [...$table, 'by', 'reason'],
            self::TableBookingReceived, self::TableBookingConfirmed, self::TableBookingTimeChanged,
            self::SellerNewTableBooking, self::SellerTableBookingTimeChanged => $table,
            self::OrderPlaced, self::OrderAccepted, self::OrderReadyForPickup, self::OrderOutForDelivery,
            self::OrderDelivered, self::OrderRefunded, self::SellerNewOrder => $order,
            default => $booking,
        };
    }

    public function defaultText(): string
    {
        return match ($this) {
            self::OrderPlaced => 'Hi {name}, your order {order_no} at {shop} is placed. Total {amount}. Track it here: {link}',
            self::OrderAccepted => 'Hi {name}, {shop} accepted your order {order_no}. Track it here: {link}',
            self::OrderRejected => 'Hi {name}, sorry, {shop} could not take your order {order_no}. Reason: {reason}. Details: {link}',
            self::OrderReadyForPickup => 'Hi {name}, your order {order_no} is ready for pickup at {shop}. Details: {link}',
            self::OrderOutForDelivery => 'Hi {name}, your order {order_no} from {shop} is out for delivery. Track it here: {link}',
            self::OrderDelivered => 'Hi {name}, your order {order_no} from {shop} is delivered. Please rate it here: {link}',
            self::OrderCancelled => 'Hi {name}, your order {order_no} at {shop} was cancelled. Reason: {reason}. Details: {link}',
            self::OrderRefunded => 'Hi {name}, the refund for your order {order_no} at {shop} is done. Details: {link}',
            self::BookingReceived => 'Hi {name}, your booking {booking_no} for {service} at {shop} on {date} at {time} is received. The provider will confirm soon. Details: {link}',
            self::BookingConfirmed => 'Hi {name}, {shop} confirmed your booking {booking_no} for {service} on {date} at {time}. Details: {link}',
            self::BookingDeclined => 'Hi {name}, sorry, {shop} could not take your booking {booking_no}. Reason: {reason}. Details: {link}',
            self::BookingChangeProposed => 'Hi {name}, {shop} proposed {date} at {time}, {amount} for your booking {booking_no}. Please accept or decline here: {link}',
            self::BookingRescheduleApproved => 'Hi {name}, {shop} moved your booking {booking_no} to {date} at {time}. Details: {link}',
            self::BookingRescheduleDeclined => 'Hi {name}, {shop} could not move your booking {booking_no}. It stays on {date} at {time}. Reason: {reason}. Details: {link}',
            self::BookingCancelled => 'Hi {name}, your booking {booking_no} at {shop} was cancelled. Reason: {reason}. Details: {link}',
            self::TableBookingReceived => 'Hi {name}, your table booking {booking_no} at {shop} for {guests} on {date}, {time} is received. The table is held for you; the restaurant will accept it soon. Details: {link}',
            self::TableBookingConfirmed => 'Hi {name}, {shop} accepted your table booking {booking_no} for {guests} on {date}, {time}. Please arrive on time. Details: {link}',
            self::TableBookingRejected => 'Hi {name}, sorry, {shop} could not take your table booking {booking_no} for {date}, {time}. Reason: {reason}. Details: {link}',
            self::TableBookingTimeChanged => 'Hi {name}, your table booking {booking_no} at {shop} is moved to {date}, {time} for {guests}. The restaurant will accept it again soon. Details: {link}',
            self::TableBookingCancelled => 'Hi {name}, your table booking {booking_no} at {shop} on {date}, {time} was cancelled by {by}. Reason: {reason}. Details: {link}',
            self::SellerNewOrder => 'New order {order_no} at {shop}. Total {amount}. Open it here: {link}',
            self::SellerOrderCancelled => 'Order {order_no} at {shop} was cancelled by {by}. Reason: {reason}. Details: {link}',
            self::SellerNewBooking => 'New booking {booking_no} at {shop}: {service} on {date} at {time}. Open it here: {link}',
            self::SellerRescheduleRequest => 'The customer asks to move booking {booking_no} to {date} at {time}. Reason: {reason}. Answer here: {link}',
            self::SellerBookingCancelled => 'Booking {booking_no} at {shop} on {date} at {time} was cancelled by {by}. Reason: {reason}. Details: {link}',
            self::SellerNewTableBooking => 'New table booking {booking_no} at {shop}: {guests} on {date}, {time}. Please accept or reject it here: {link}',
            self::SellerTableBookingTimeChanged => 'The customer moved table booking {booking_no} to {date}, {time} for {guests}. Please accept or reject it again here: {link}',
            self::SellerTableBookingCancelled => 'Table booking {booking_no} at {shop} on {date}, {time} was cancelled by {by}. Reason: {reason}. Details: {link}',
        };
    }
}
