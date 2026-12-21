<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ClaimsATable;
use App\Actions\TableBooking\Data\PlaceTableBookingData;
use App\Booking\StoredTime;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Support\BookingReference;
use App\TableBooking\TableBookingDoor;
use App\TableBooking\TableCalendar;
use Illuminate\Support\Facades\DB;

/**
 * Books the smallest free table that seats the party. Confirmed at once when
 * the restaurant chose so, otherwise it waits for the restaurant's answer; the
 * table is held either way. Free of charge: no payment is ever involved.
 */
final class PlaceTableBookingAction
{
    use ClaimsATable;

    public function __construct(
        private readonly TableBookingDoor $door,
        private readonly TableCalendar $calendar,
        private readonly TableBookingSetupRepositoryContract $setup,
        private readonly TableBookingRepositoryContract $bookings,
    ) {}

    public function handle(PlaceTableBookingData $data): TableBooking
    {
        if ($this->door->openStore($data->sellerId) === null) {
            throw new TableBookingRefusedException('This restaurant is not taking table bookings right now.', 'date');
        }

        if ($data->guests < 1) {
            throw new TableBookingRefusedException('Enter the number of guests.', 'guests');
        }

        return DB::transaction(function () use ($data): TableBooking {
            $this->lockStore($data->sellerId);
            $table = $this->claimTable($this->calendar, $data->sellerId, $data->startsAt, $data->guests);
            $settings = $this->setup->settings($data->sellerId);
            $note = trim((string) $data->note);

            $booking = new TableBooking([
                'reference' => $this->uniqueReference(),
                'customer_id' => $data->customerId,
                'seller_id' => $data->sellerId,
                'dining_table_id' => $table->id,
                'table_name' => $table->name,
                'guests' => $data->guests,
                'starts_at' => StoredTime::of($data->startsAt),
                'ends_at' => StoredTime::of($data->startsAt->addMinutes($settings->holdMinutes)),
                'contact_name' => mb_substr(trim($data->contactName), 0, 80),
                'contact_phone' => $data->contactPhone,
                'note' => $note === '' ? null : mb_substr($note, 0, 300),
            ]);
            $booking->forceFill([
                'status' => ($settings->autoConfirm ? TableBookingStatus::Confirmed : TableBookingStatus::Requested)->value,
            ])->save();

            return $booking;
        });
    }

    private function uniqueReference(): string
    {
        do {
            $reference = BookingReference::generate(BookingReference::TABLE_PREFIX);
        } while ($this->bookings->referenceExists($reference));

        return $reference;
    }
}
