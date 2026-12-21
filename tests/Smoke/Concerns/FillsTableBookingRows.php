<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\BookingActor;
use App\Enums\BusinessType;
use App\Enums\DiningArea;
use App\Enums\SellerStatus;
use App\Enums\TableBookingStatus;
use App\Models\Category;
use App\Models\User;

/** A restaurant that takes table bookings, with one in every state. Part of BuildsEveryStatus. */
trait FillsTableBookingRows
{
    private User $restaurantOwner;

    private function fillTableBookingRows(): void
    {
        $root = Category::query()->create([
            'business_type' => BusinessType::Food->value, 'name' => 'Restaurants', 'slug' => 'restaurants', 'sort_order' => 3, 'is_active' => true,
        ]);
        $restaurant = $this->storeIn(SellerStatus::Approved, $root, 'Masala House');
        $this->restaurantOwner = User::query()->findOrFail($restaurant->user_id);

        $this->row('table_booking_settings', ['seller_id' => $restaurant->id, 'is_enabled' => true, 'auto_confirm' => false, 'hold_minutes' => 90]);
        $this->row('table_booking_closures', ['seller_id' => $restaurant->id, 'closed_on' => now()->addDays(20)->toDateString(), 'note' => 'Private party']);

        foreach (range(1, 7) as $weekday) {
            $this->row('table_booking_sessions', ['seller_id' => $restaurant->id, 'weekday' => $weekday, 'opens_at' => '12:00:00', 'closes_at' => '15:00:00']);
        }

        foreach (DiningArea::cases() as $index => $area) {
            $table = $this->row('dining_tables', ['seller_id' => $restaurant->id, 'name' => 'T'.($index + 1), 'seats' => 2 + $index * 2, 'area' => $area->value, 'is_active' => $index !== 3]);
        }

        foreach (TableBookingStatus::cases() as $index => $status) {
            $expired = $status === TableBookingStatus::Expired;
            $start = $expired ? now()->subDay()->setTime(12, 0) : now()->addDays($index + 1)->setTime(12, 0);
            $this->row('table_bookings', [
                'reference' => 'ZTB-'.(1000 + $index), 'customer_id' => $this->customer->id, 'seller_id' => $restaurant->id,
                'dining_table_id' => $table, 'table_name' => 'T4', 'guests' => 4,
                'status' => ($expired ? TableBookingStatus::Requested : $status)->value, 'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(90),
                'contact_name' => 'Asha', 'contact_phone' => '9900110044', 'note' => 'Window seat', 'status_reason' => 'Asked by phone',
                'cancelled_by' => $status === TableBookingStatus::Cancelled ? BookingActor::Provider->value : null,
            ]);
        }
    }
}
