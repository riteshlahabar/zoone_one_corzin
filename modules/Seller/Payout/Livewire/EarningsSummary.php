<?php

declare(strict_types=1);

namespace Modules\Seller\Payout\Livewire;

use App\Enums\BusinessType;
use App\Support\SellerItemKinds;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Payout\MonthlyEarnings;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\StoreTrades;

/**
 * What the store has earned: the month in progress, the one before it, and the
 * lifetime figure, over a six-month breakdown.
 *
 * Every figure is read back from the snapshot columns on the orders themselves
 * — items total, commission, payout — so this screen cannot disagree with what
 * the Completed queue showed for the same order. It recomputes nothing and it
 * writes nothing: a seller may look at their earnings, never adjust them.
 *
 * Delivered orders only, which is OrderStatus::isPayoutEligible()'s rule, so a
 * rejected or cancelled order is absent rather than shown as zero.
 *
 * It does not poll. Earnings move when an order is delivered, which is the
 * seller's own click on another screen, so a refresh is theirs to ask for.
 */
#[Layout('cuba.layouts.master')]
final class EarningsSummary extends Component
{
    public function render(): View
    {
        // The store always comes off the session, never a URL: there is no id
        // on any Earnings route for a seller to swap for a rival's.
        $store = app(CurrentStore::class)->orFail();
        $sellerId = (int) $store->id;
        $trades = app(StoreTrades::class);

        $earnings = app(MonthlyEarnings::class);

        return view('seller-payout::summary', [
            'thisMonth' => $earnings->month($sellerId),
            'thisMonthLabel' => $earnings->label(),
            'lastMonth' => $earnings->month($sellerId, 1),
            'lastMonthLabel' => $earnings->label(1),
            'lifetime' => $earnings->lifetime($sellerId),
            'months' => $earnings->lastMonths($sellerId),
            // Orders and bookings are shown only for a store that takes them.
            'orders' => $trades->takesOrders($store),
            'bookings' => $trades->takesBookings($store),
            // A hotel's bookings count after check-out, not on a Complete click, and have no visit fee.
            'stays' => SellerItemKinds::type($store) === BusinessType::Lodging,
            // A restaurant's paid table bookings count too, when marked completed or no-show.
            'tables' => SellerItemKinds::type($store) === BusinessType::Food,
        ])->layoutData([
            'pageTitle' => 'Earnings',
            'breadcrumbs' => [['label' => 'Earnings'], ['label' => 'Summary']],
        ]);
    }
}
