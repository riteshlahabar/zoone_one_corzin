<?php

declare(strict_types=1);

namespace Modules\Customer\TableBooking\Livewire;

use App\Repositories\Contracts\TableBookingRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/** The customer's table bookings, nested on My Bookings above the services. Nothing is drawn when there are none. */
#[On('purchase-reviewed')]
final class MyTableBookings extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    public function render(TableBookingRepositoryContract $bookings): View
    {
        return view('customer::table-booking.my-list', [
            'rows' => $bookings->customerQuery((int) Auth::id())->with('reviews:id,table_booking_id,item_id,rating')->latest('starts_at')->latest('id')
                ->paginate(self::PER_PAGE, ['*'], 'tables'),
        ]);
    }
}
