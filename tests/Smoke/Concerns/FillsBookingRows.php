<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceLocation;
use App\Models\Booking;

/** Bookings in every state, with every event kind. Part of BuildsEveryStatus. */
trait FillsBookingRows
{
    private function fillBookingRows(): void
    {
        foreach (BookingStatus::cases() as $index => $status) {
            $location = $this->pick(ServiceLocation::cases(), $index);
            $start = now()->addDays($index + 1)->setTime(10, 0);
            $booking = $this->row('bookings', [
                'reference' => 'ZB-'.(1000 + $index), 'customer_id' => $this->customer->id, 'seller_id' => $this->provider->id,
                'service_item_id' => $this->service->id, 'package_item_id' => $this->package->id, 'status' => $status->value,
                'location' => $location->value, 'address_id' => $this->home->id, 'address_text' => '14 Market Lane, Pune',
                'contact_phone' => '9900110044', 'service_pincode' => '411001',
                'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'service_name' => 'Deep home cleaning', 'package_name' => 'Basic',
                'duration_min_minutes' => 60, 'duration_max_minutes' => 90, 'status_reason' => 'Asked by the customer',
                'payment_method' => $this->pick([Booking::PAY_ONLINE, Booking::PAY_AFTER_SERVICE], $index),
                'proposed_starts_at' => $status === BookingStatus::AwaitingCustomer ? $start->copy()->addDay() : null,
                'reschedule_starts_at' => $status === BookingStatus::Confirmed ? $start->copy()->addDay() : null,
                'price' => 499, 'visit_fee' => 49, 'total' => 548, 'commission_rate_bps' => 1000, 'commission' => 49.9, 'seller_payout' => 498.1,
                'completed_at' => $status === BookingStatus::Completed ? now() : null,
            ]);

            foreach (BookingEventKind::cases() as $step => $kind) {
                $this->row('booking_events', [
                    'booking_id' => $booking, 'kind' => $kind->value, 'actor' => $this->pick(BookingActor::cases(), $step)->value,
                    'note' => 'By phone', 'created_at' => now(),
                ], false);
            }

            $this->row('payments', [
                'booking_id' => $booking, 'gateway' => $this->pick(['razorpay', 'offline'], $index), 'gateway_order_id' => 'booking-'.$index,
                'status' => $this->pick(PaymentStatus::cases(), $index)->value, 'amount' => 548, 'paid_at' => now(),
            ]);
        }

        foreach ([null, 'Yes, on Saturday.'] as $reply) {
            $this->row('enquiries', [
                'customer_id' => $this->customer->id, 'seller_id' => $this->provider->id, 'item_id' => $this->service->id,
                'message' => 'Do you clean sofas?', 'reply' => $reply, 'replied_at' => $reply === null ? null : now(),
            ]);
        }
    }
}
