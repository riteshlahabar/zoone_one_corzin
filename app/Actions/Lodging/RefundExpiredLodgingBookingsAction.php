<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Coupon\ReleaseCouponRedemptionAction;
use App\Models\LodgingBooking;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * A paid request the lodge never answered reads as expired once its check-in
 * date is over (LodgingBooking::currentStatus), and nobody can move it after
 * that. Its coupon use and its payment go back here, as on a rejection. Run by
 * lodging-bookings:settle; a refunded payment is not found again, so a second
 * run changes nothing.
 */
final class RefundExpiredLodgingBookingsAction
{
    public function __construct(
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly RefundLodgingBookingAction $refund,
        private readonly ReleaseCouponRedemptionAction $release,
    ) {}

    /** @return int how many expired bookings were refunded */
    public function run(): int
    {
        $expired = $this->bookings->expiredStillPaid();
        $expired->each(function (LodgingBooking $booking): void {
            $this->giveCouponBack($booking);
            $this->refund->handle($booking, 'Lodging booking expired: the lodge did not answer in time.');
        });

        return $expired->count();
    }

    /** Before the refund, because a refunded booking is not found again. On the locked row, so two runs give one use back once. */
    private function giveCouponBack(LodgingBooking $booking): void
    {
        DB::transaction(function () use ($booking): void {
            LodgingBooking::query()->whereKey($booking->id)->lockForUpdate()->first();
            $this->release->handle($booking);
        });
    }
}
