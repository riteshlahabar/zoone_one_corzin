<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ClaimsATable;
use App\Booking\StoredTime;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\TableBooking\TableBookingCutoff;
use App\TableBooking\TableBookingDoor;
use App\TableBooking\TableCalendar;
use App\TableBooking\TableChooser;
use App\TableBooking\TableSlotOptions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The customer moves a booking to another free time. It stays on its table
 * while that can still be had then, or else gets the smallest free one, and
 * waits for the restaurant to accept it again. The old time is given up at
 * once. The new slot must offer what was booked (table only, or with food).
 */
final class ChangeTableBookingTimeAction
{
    use ClaimsATable;

    public function __construct(
        private readonly TableBookingDoor $door,
        private readonly TableCalendar $calendar,
        private readonly TableChooser $chooser,
        private readonly TableBookingCutoff $cutoff,
    ) {}

    public function handle(TableBooking $booking, CarbonImmutable $startsAt): TableBooking
    {
        $sellerId = (int) $booking->seller_id;

        if ($this->door->openStore($sellerId) === null) {
            throw new TableBookingRefusedException('This restaurant is not taking table bookings right now, so the time cannot be changed.', 'date');
        }

        return DB::transaction(function () use ($booking, $sellerId, $startsAt): TableBooking {
            $this->lockStore($sellerId);
            $row = TableBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $refusal = $this->cutoff->changeRefusal($row);

            if ($refusal !== null) {
                throw new TableBookingRefusedException($refusal, 'date');
            }

            if ($row->starts_at->equalTo($startsAt)) {
                throw new TableBookingRefusedException('That is the time you already have. Choose another one.', 'time');
            }

            $slot = $this->claimTable($this->calendar, $sellerId, $startsAt, $row->guests, (int) $row->id);
            TableSlotOptions::assertOffered($slot, (bool) $row->with_food, 'time', 'Choose another time.');
            $table = $this->chooser->keep($sellerId, (int) $row->dining_table_id, $slot, $row->guests) ?? $slot['table'];

            $row->fill([
                'dining_table_id' => $table->id,
                'table_name' => $table->name,
                'starts_at' => StoredTime::of($startsAt),
                'ends_at' => StoredTime::of($slot['end']),
            ])->forceFill([
                'status' => TableBookingStatus::Requested->value,
            ])->save();

            return $row;
        });
    }
}
