<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Models\Booking;
use App\Repositories\Contracts\BookingRepositoryContract;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Loads `$bookingId` scoped to the signed-in customer on every request, so
 * another customer's booking id is a 404, never a record.
 */
trait ResolvesCustomerBooking
{
    public int $bookingId;

    private ?Booking $resolvedBooking = null;

    private function booking(): Booking
    {
        return $this->resolvedBooking ??= app(BookingRepositoryContract::class)->findForCustomer($this->bookingId, (int) Auth::id())
            ?? throw new NotFoundHttpException;
    }

    private function forgetBooking(): void
    {
        $this->resolvedBooking = null;
    }
}
