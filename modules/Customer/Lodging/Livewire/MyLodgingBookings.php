<?php

declare(strict_types=1);

namespace Modules\Customer\Lodging\Livewire;

use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/** The customer's room bookings, nested on My Bookings below the table bookings. Nothing is drawn when there are none. */
final class MyLodgingBookings extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    public function render(LodgingBookingRepositoryContract $bookings): View
    {
        return view('customer::lodging.my-list', [
            'rows' => $bookings->customerQuery((int) Auth::id())->latest('check_in')->latest('id')
                ->paginate(self::PER_PAGE, ['*'], 'stays'),
        ]);
    }
}
