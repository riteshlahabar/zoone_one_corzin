<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\Cart\RemoveBoughtLinesAction;
use App\Actions\TableBooking\Concerns\MovesTableBookings;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;
use App\Repositories\Contracts\CartRepositoryContract;

/**
 * Requirement 7.1, as for service bookings: the online payment for a table
 * booking was captured, so it goes to the restaurant to accept. Dishes that
 * came from the basket leave it now, like Buy Now; unpaid, they stay.
 */
final class RecordTableBookingPaymentAction
{
    use MovesTableBookings;

    public function handle(TableBooking $booking): TableBooking
    {
        $paid = $this->move($booking, TableBookingStatus::Requested, BookingActor::System);
        $this->clearBasket($paid);

        return $paid;
    }

    private function clearBasket(TableBooking $booking): void
    {
        $itemIds = $booking->dishes()->where('from_cart', true)->whereNotNull('item_id')->pluck('item_id')->all();
        $cart = $itemIds === [] ? null : app(CartRepositoryContract::class)->findForStore((int) $booking->customer_id, (int) $booking->seller_id);

        if ($cart === null) {
            return;
        }

        $lineIds = $cart->lines()->whereIn('item_id', $itemIds)->pluck('id')->all();

        if ($lineIds !== []) {
            app(RemoveBoughtLinesAction::class)->handle($cart, $lineIds, false);
        }
    }
}
