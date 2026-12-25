<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\BookingActor;
use App\Enums\BusinessType;
use App\Enums\LodgingBookingStatus;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\User;

/** A lodge with one booking in every state, a walk-in and a closed room. Part of BuildsEveryStatus. */
trait FillsLodgingRows
{
    private User $lodgeOwner;

    private function fillLodgingRows(): void
    {
        $root = Category::query()->create([
            'business_type' => BusinessType::Lodging->value, 'name' => 'Lodges', 'slug' => 'lodges', 'sort_order' => 4, 'is_active' => true,
        ]);
        $lodge = $this->storeIn(SellerStatus::Approved, $root, 'Lake Lodge');
        $this->lodgeOwner = User::query()->findOrFail($lodge->user_id);

        $this->row('lodging_settings', ['seller_id' => $lodge->id, 'check_in_time' => '12:00', 'check_out_time' => '11:00', 'cancel_window_hours' => 24]);
        $type = $this->row('lodging_room_types', ['seller_id' => $lodge->id, 'name' => 'Standard AC Room', 'price_per_night_paise' => 150000, 'max_guests' => 2, 'photos' => '[]', 'is_active' => true]);

        foreach (['101', '102', 'Garden room'] as $index => $name) {
            $room = $this->row('lodging_rooms', ['seller_id' => $lodge->id, 'lodging_room_type_id' => $type, 'name' => $name, 'is_open' => $index !== 1]);
        }

        $this->row('lodging_walk_ins', ['lodging_room_id' => $room, 'check_in' => now()->toDateString(), 'check_out' => now()->addDays(2)->toDateString()]);

        foreach (LodgingBookingStatus::cases() as $index => $status) {
            $expired = $status === LodgingBookingStatus::Expired;
            $from = $expired ? now()->subDays(3) : now()->addDays($index * 3 + 3);
            $booking = $this->row('lodging_bookings', [
                'reference' => 'ZLB-'.(1000 + $index), 'customer_id' => $this->customer->id, 'seller_id' => $lodge->id,
                'lodging_room_type_id' => $type, 'room_type_name' => 'Standard AC Room',
                'check_in' => $from->toDateString(), 'check_out' => $from->copy()->addDays(2)->toDateString(),
                'check_in_time' => '12:00', 'check_out_time' => '11:00', 'cancel_window_hours' => 24, 'guests' => 2,
                'price_per_night_paise' => 150000, 'total_paise' => 300000, 'commission_paise' => 30000, 'seller_payout_paise' => 270000,
                'contact_name' => 'Asha', 'contact_phone' => '9900110044',
                'status' => ($expired ? LodgingBookingStatus::Requested : $status)->value, 'status_reason' => 'Room under repair',
                'cancelled_by' => $status === LodgingBookingStatus::Cancelled ? BookingActor::Provider->value : null,
            ]);
            $this->row('lodging_booking_rooms', ['lodging_booking_id' => $booking, 'lodging_room_id' => $room, 'room_name' => 'Garden room']);
        }
    }
}
