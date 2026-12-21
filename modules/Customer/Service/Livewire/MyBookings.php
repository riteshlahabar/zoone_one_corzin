<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Booking\BookingChangeGate;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\LikePattern;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * `/account/bookings` — the customer's service bookings with the design's
 * four tabs, a search over reference / service / provider, and a sort.
 * Every row comes from BookingRepository::customerQuery(Auth::id()).
 */
#[Layout('customer::layouts.app')]
#[On('purchase-reviewed')]
#[Title('My Bookings')]
final class MyBookings extends Component
{
    use WithPagination;

    public const PER_PAGE = 10;

    #[Url(as: 'tab', except: 'all')]
    public string $tab = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'sort', except: 'newest')]
    public string $sort = 'newest';

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['all', 'upcoming', 'completed', 'cancelled'], true) ? $tab : 'all';
        $this->resetPage();
    }

    public function updated(): void
    {
        $this->search = mb_substr(trim($this->search), 0, 80);
        $this->sort = $this->sort === 'oldest' ? 'oldest' : 'newest';
        $this->resetPage();
    }

    public function render(BookingRepositoryContract $bookings, BookingChangeGate $gate): View
    {
        $customer = Auth::user();
        abort_if($customer === null, 403);
        $query = $bookings->customerQuery((int) $customer->id, $this->tab, $this->sort);

        if ($this->search !== '') {
            $like = LikePattern::contains($this->search);
            $query->where(fn (Builder $q) => $q->where('reference', 'like', $like)
                ->orWhere('service_name', 'like', $like)
                ->orWhereHas('seller', fn (Builder $s) => $s->where('store_name', 'like', $like)));
        }

        return view('customer::service.my-bookings', [
            'customer' => $customer,
            'rows' => $query->paginate(self::PER_PAGE),
            'counts' => $bookings->customerCounts((int) $customer->id),
            'gate' => $gate,
        ]);
    }
}
