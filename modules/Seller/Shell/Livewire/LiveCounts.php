<?php

declare(strict_types=1);

namespace Modules\Seller\Shell\Livewire;

use App\Support\EarningsTotals;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\DashboardFigures;

/**
 * The dashboard's four live tiles — waiting, in progress, today's orders and
 * today's earnings. Nested and polled on its own, because a seller leaves the
 * dashboard open and a new order must not wait for a refresh, while the rest
 * of the screen has no reason to re-render every fifteen seconds.
 *
 * It holds no public property: the store is read off the session on every
 * render, so a poll request has no id in it to tamper with.
 */
final class LiveCounts extends Component
{
    public function render(): View
    {
        $seller = app(CurrentStore::class)->get();

        return view('seller-shell::live-counts', $seller === null
            ? ['waiting' => 0, 'inProgress' => 0, 'todayOrders' => 0, 'today' => EarningsTotals::empty()]
            : app(DashboardFigures::class)->live((int) $seller->id));
    }
}
