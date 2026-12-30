<?php

declare(strict_types=1);

namespace Modules\Seller\Shell\Livewire;

use App\Enums\StaffPermission;
use App\Support\EarningsTotals;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\DashboardFigures;
use Modules\Seller\Shell\DashboardLayout;

/**
 * The dashboard's four live tiles — waiting, in progress, today's orders and
 * today's earnings, or their bookings twins for a service store. Nested and
 * polled on its own, because a seller leaves the dashboard open and a new order
 * must not wait for a refresh, while the rest of the screen has no reason to
 * re-render every fifteen seconds.
 *
 * It holds no public property: the store is read off the session on every
 * render, so a poll request has no id in it to tamper with.
 */
final class LiveCounts extends Component
{
    public function render(): View
    {
        $seller = app(CurrentStore::class)->withVertical();

        $gate = app(PanelGate::class);
        $layout = DashboardLayout::for($seller);
        $takesBookings = $seller !== null && $layout->takesBookings;
        $worksList = $layout->listsWork && $gate->may($takesBookings ? StaffPermission::Bookings : StaffPermission::Orders);
        $seesEarnings = $layout->earns && $gate->may(StaffPermission::Earnings);

        // A staff user with neither area, or a store that takes only enquiries, has no tile here, and nothing to poll for.
        if (! $worksList && ! $seesEarnings) {
            return view('seller-shell::live-nothing');
        }

        $shown = ['worksList' => $worksList, 'seesEarnings' => $seesEarnings];

        if ($takesBookings) {
            return view('seller-shell::live-booking-counts', $shown + app(DashboardFigures::class)->liveBookings((int) $seller->id));
        }

        return view('seller-shell::live-counts', $shown + ($seller === null
            ? ['waiting' => 0, 'inProgress' => 0, 'todayOrders' => 0, 'today' => EarningsTotals::empty()]
            : app(DashboardFigures::class)->live((int) $seller->id)));
    }
}
