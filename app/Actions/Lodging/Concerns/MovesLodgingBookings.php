<?php

declare(strict_types=1);

namespace App\Actions\Lodging\Concerns;

use App\Actions\Coupon\ReleaseCouponRedemptionAction;
use App\Actions\Lodging\RefundLodgingBookingAction;
use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingBooking;
use App\StateMachine\LodgingBookingStateMachine;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * The one way a lodging booking's status moves: on the locked, freshly read
 * row, looked up among its owner's own. As for table bookings, one that is
 * rejected or cancelled gives its coupon use back in the same move and is
 * refunded once that is saved. It moves with all its rooms: they are held by
 * its status alone.
 */
trait MovesLodgingBookings
{
    public function __construct(private readonly LodgingBookingStateMachine $machine) {}

    /**
     * @param  array{seller_id?: int, customer_id?: int}  $owner  whose it must be; empty for the system
     * @param  ?Closure(LodgingBooking): void  $check  refuses by throwing, on the locked row
     */
    private function move(int $bookingId, array $owner, LodgingBookingStatus $target, BookingActor $actor, ?string $reason = null, ?Closure $check = null): LodgingBooking
    {
        $stops = in_array($target, [LodgingBookingStatus::Rejected, LodgingBookingStatus::Cancelled], true);

        $moved = DB::transaction(function () use ($bookingId, $owner, $target, $actor, $reason, $check, $stops): LodgingBooking {
            $row = LodgingBooking::query()->whereKey($bookingId)->where($owner)->lockForUpdate()->first()
                ?? throw new LodgingRefusedException('This booking was not found.', 'booking');
            $check === null ? null : $check($row);
            $this->machine->assert($row->current_status, $target, $actor);

            $row->forceFill([
                'status' => $target->value,
                'status_reason' => $reason,
                'cancelled_by' => $target === LodgingBookingStatus::Cancelled ? $actor->value : null,
            ])->save();

            if ($stops) {
                app(ReleaseCouponRedemptionAction::class)->handle($row);
            }

            return $row;
        });

        if ($stops) {
            app(RefundLodgingBookingAction::class)->handle($moved, 'Lodging booking '.($target === LodgingBookingStatus::Rejected ? 'rejected' : 'cancelled').'.');
        }

        return $moved;
    }
}
