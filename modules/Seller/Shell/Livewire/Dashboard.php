<?php

declare(strict_types=1);

namespace Modules\Seller\Shell\Livewire;

use App\Models\Seller;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;

/**
 * The approved store's landing screen: the shutter, the two order counts that
 * decide what a seller does next, and the store's own settings at a glance.
 *
 * It polls, like the incoming queue, because a seller leaves this screen open
 * and a new order must not wait for a refresh to be noticed. Money is left off
 * it on purpose: earnings belong on the Earnings screens, which read the same
 * snapshot columns and do not poll.
 */
#[Layout('cuba.layouts.master')]
final class Dashboard extends Component
{
    public function render(): View
    {
        $seller = $this->seller();
        $sellerId = $seller === null ? null : (int) $seller->id;

        return view('seller-shell::dashboard', [
            'seller' => $seller,
            // Trading state is not passed down: the nested StoreShutter owns
            // it, so the badge and the switch can never disagree.
            'minOrder' => $seller?->minOrder(),
            'pendingKyc' => (bool) $seller?->hasPendingKyc(),
            ...$this->counts($sellerId),
        ])->layoutData([
            'pageTitle' => $seller?->store_name ?? 'Dashboard',
            'breadcrumbs' => [['label' => 'Dashboard']],
        ]);
    }

    /**
     * The three numbers worth a tile, each from a repository rather than a
     * query written here.
     *
     * @return array<string, int>
     */
    private function counts(?int $sellerId): array
    {
        if ($sellerId === null) {
            return ['waiting' => 0, 'inProgress' => 0, 'onSale' => 0, 'catalogSize' => 0];
        }

        $orders = app(OrderRepositoryContract::class);
        $items = app(ItemRepositoryContract::class);

        return [
            'waiting' => $orders->awaitingSellerCount($sellerId),
            'inProgress' => $orders->liveCountForSeller($sellerId),
            'onSale' => $items->sellableCountForSeller($sellerId),
            'catalogSize' => $items->countForSeller($sellerId),
        ];
    }

    /** The signed-in account's own store, never one named in the URL. */
    private function seller(): ?Seller
    {
        return app(CurrentStore::class)->withVertical();
    }
}
