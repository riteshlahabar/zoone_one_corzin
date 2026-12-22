<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Concerns;

use App\Actions\TableBooking\RefundTableBookingAction;
use App\Actions\Wallet\RecordTableBookingEarningAction;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\StateMachine\TableBookingStateMachine;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * The one way a table booking's status moves: on the locked, freshly read row.
 *
 * As for service bookings (ChangesBookingStatus): a completed visit earns the
 * restaurant its share in the same transaction, and a rejected or cancelled
 * booking paid online is refunded once the move is saved. A no-show keeps
 * what was paid: the table was held and the food made, so it earns as well.
 */
trait MovesTableBookings
{
    public function __construct(private readonly TableBookingStateMachine $machine) {}

    /** @param  ?Closure(TableBooking): void  $check  refuses by throwing, on the locked row */
    private function move(TableBooking $booking, TableBookingStatus $target, BookingActor $actor, ?string $reason = null, ?Closure $check = null): TableBooking
    {
        $moved = DB::transaction(function () use ($booking, $target, $actor, $reason, $check): TableBooking {
            $row = TableBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $check === null ? null : $check($row);
            $this->machine->assert($row->current_status, $target, $actor);

            $row->forceFill([
                'status' => $target->value,
                'status_reason' => $reason,
                'cancelled_by' => $target === TableBookingStatus::Cancelled ? $actor->value : null,
            ])->save();

            if (in_array($target, [TableBookingStatus::Completed, TableBookingStatus::NoShow], true)) {
                app(RecordTableBookingEarningAction::class)->handle($row);
            }

            return $row;
        });

        if (in_array($target, [TableBookingStatus::Rejected, TableBookingStatus::Cancelled], true)) {
            app(RefundTableBookingAction::class)->handle($moved, 'Table booking '.strtolower($target->label()).'.');
        }

        return $moved;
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
