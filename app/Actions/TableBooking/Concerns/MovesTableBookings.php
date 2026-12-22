<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Concerns;

use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\StateMachine\TableBookingStateMachine;
use Closure;
use Illuminate\Support\Facades\DB;

/** The one way a table booking's status moves: on the locked, freshly read row. */
trait MovesTableBookings
{
    public function __construct(private readonly TableBookingStateMachine $machine) {}

    /** @param  ?Closure(TableBooking): void  $check  refuses by throwing, on the locked row */
    private function move(TableBooking $booking, TableBookingStatus $target, BookingActor $actor, ?string $reason = null, ?Closure $check = null): TableBooking
    {
        return DB::transaction(function () use ($booking, $target, $actor, $reason, $check): TableBooking {
            $row = TableBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $check === null ? null : $check($row);
            $this->machine->assert($row->current_status, $target, $actor);

            $row->forceFill([
                'status' => $target->value,
                'status_reason' => $reason,
                'cancelled_by' => $target === TableBookingStatus::Cancelled ? $actor->value : null,
            ])->save();

            return $row;
        });
    }

    private function requireReason(?string $reason): string
    {
        $reason = trim((string) $reason);

        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) {
            throw new TableBookingRefusedException('Give a reason of 5 to 500 characters. The customer reads it.', 'reason');
        }

        return $reason;
    }
}
