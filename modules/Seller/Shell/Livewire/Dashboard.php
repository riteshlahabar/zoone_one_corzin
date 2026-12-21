<?php

declare(strict_types=1);

namespace Modules\Seller\Shell\Livewire;

use App\Models\Seller;
use App\Support\EarningsTotals;
use App\Support\SubscriptionGate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\DashboardFigures;
use Modules\Seller\Shell\DashboardLayout;
use Modules\Seller\Shell\InactivityCountdown;
use Modules\Seller\Shell\StoreWords;

/**
 * The approved store's landing screen: quick actions, the shutter, live order
 * and today's figures, this month's earnings, recent orders, low stock, and
 * the store's own settings at a glance. DashboardLayout says which of them the
 * store's business type has: a service store shows bookings, not orders.
 *
 * Only the live counts poll, and they do it in the nested LiveCounts component
 * so a poll re-renders four tiles rather than the whole screen. The store id
 * always comes off the session, never from the browser.
 */
#[Layout('cuba.layouts.master')]
final class Dashboard extends Component
{
    public function render(): View
    {
        $figures = app(DashboardFigures::class);
        $seller = app(CurrentStore::class)->withVertical();
        $sellerId = $seller === null ? null : (int) $seller->id;
        $layout = DashboardLayout::for($seller);

        return view('seller-shell::dashboard', [
            'seller' => $seller,
            'layout' => $layout,
            'words' => StoreWords::for($seller),
            // Trading state is not passed down: the nested StoreShutter owns
            // it, so the badge and the switch can never disagree.
            'minOrder' => $seller?->minOrder(),
            'kycState' => $this->kycState($seller),
            'hiddenForPlan' => $sellerId !== null && ! app(SubscriptionGate::class)->allowsSelling($sellerId),
            'inactivity' => app(InactivityCountdown::class)->for($seller),
            'month' => $sellerId === null ? EarningsTotals::empty() : $figures->thisMonth($sellerId),
            'recentOrders' => $sellerId === null || $layout->takesBookings ? new Collection : $figures->recentOrders($sellerId),
            'recentBookings' => $sellerId === null || ! $layout->takesBookings ? new Collection : $figures->recentBookings($sellerId),
            'lowStock' => $sellerId === null || ! $layout->watchesStock ? new Collection : $figures->lowStock($sellerId),
            'lowStockAt' => DashboardFigures::LOW_STOCK_AT,
            ...($sellerId === null ? ['onSale' => 0, 'catalogSize' => 0] : $figures->catalog($sellerId)),
        ])->layoutData([
            'pageTitle' => $seller?->store_name ?? 'Dashboard',
            'breadcrumbs' => [['label' => 'Dashboard']],
        ]);
    }

    /**
     * 'unverified' when an uploaded paper (an extra one, or a replacement) is
     * still awaiting the admin, null otherwise. A store with no verified
     * compulsory papers never reaches the dashboard (EnsureSellerApproved).
     */
    private function kycState(?Seller $seller): ?string
    {
        if ($seller === null) {
            return null;
        }

        return $seller->documents()->asked()->whereNull('verified_at')->exists() ? 'unverified' : null;
    }
}
