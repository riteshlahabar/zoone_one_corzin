<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Exceptions\BookingTransitionDeniedException;
use App\Models\Booking;
use App\Repositories\Contracts\SellerBookingRuleRepositoryContract;

/**
 * The provider calls off a confirmed booking. Allowed only when the store's
 * BookingRules let it, and only by the store that owns the booking — the
 * floor is here, not just in the screen. The reason (5–500 chars) is shown
 * to the customer. Cancelled stops holding a slot, so the time frees itself.
 */
final class ProviderCancelBookingAction
{
    use ChangesBookingStatus;

    public const REASON_MIN = 5;

    public const REASON_MAX = 500;

    public function handle(Booking $booking, int $sellerId, ?string $reason): Booking
    {
        if ((int) $booking->seller_id !== $sellerId) {
            throw new BookingTransitionDeniedException('This booking belongs to another store.');
        }

        if (! app(SellerBookingRuleRepositoryContract::class)->forSeller($sellerId)->providerCanCancel) {
            throw new BookingTransitionDeniedException('Your booking rules do not allow you to cancel confirmed bookings.');
        }

        if ($booking->status !== BookingStatus::Confirmed) {
            throw new BookingTransitionDeniedException('Only a confirmed booking can be cancelled by the provider.');
        }

        $reason = $this->requireReason($reason, 'Tell the customer why you are cancelling.');
        $length = mb_strlen($reason);

        if ($length < self::REASON_MIN || $length > self::REASON_MAX) {
            throw new BookingTransitionDeniedException('The reason must be 5 to 500 characters.');
        }

        return $this->move($booking, BookingStatus::Cancelled, BookingActor::Provider, BookingEventKind::ProviderCancelled, $reason);
    }
}
