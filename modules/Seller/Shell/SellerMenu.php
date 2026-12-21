<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Models\Seller;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Support\Facades\Route;

/**
 * The seller sidebar, as data for the shared Cuba partial.
 *
 * Two rules decide what a seller sees:
 *
 *  1. Status. Only an approved store may trade, so a pending or rejected seller
 *     is shown the two things it may actually do — KYC and its approval status —
 *     rather than a full menu that 403s on every click.
 *  2. Existence. An item whose route is not registered yet is dropped, so the
 *     panel stays usable while the remaining screens are still being built.
 *
 * Route names follow docs/rules/naming.md: `panel.module.action`, with the
 * module singular — `seller.order.incoming`, matching `admin.seller.index`.
 */
final class SellerMenu
{
    public function __construct(
        private readonly OrderRepositoryContract $orders,
        private readonly SellerMenuPruner $pruner = new SellerMenuPruner,
    ) {}

    /**
     * @param  bool  $mayTrade  SellerPanelAccess::allowsStore() — approved, with KYC
     *                          verified or being checked again — from the caller.
     * @return list<array<string, mixed>>
     */
    public function for(?Seller $seller, bool $mayTrade): array
    {
        return $this->pruner->prune($seller !== null && $mayTrade ? $this->tradingMenu($seller) : $this->restrictedMenu());
    }

    /** The full menu, for an approved store. */
    private function tradingMenu(Seller $seller): array
    {
        $waiting = $this->waitingBadge($seller);

        return [
            ...$this->storeManagement(),
            ['heading' => 'Store: '.$seller->store_name],
            [
                'label' => 'Dashboard',
                'route' => 'seller.dashboard',
                'icon' => 'home',
                'active' => 'seller.dashboard',
            ],
            ['heading' => 'Selling'],
            [
                'label' => 'Orders',
                'icon' => 'to-do',
                'active' => 'seller.order.*',
                // The one count worth interrupting a seller for: orders that
                // are waiting on their decision and nobody else's.
                'badge' => $waiting,
                'badgeColour' => 'danger',
                'children' => [
                    [
                        'label' => 'Incoming',
                        'route' => 'seller.order.incoming',
                        'active' => 'seller.order.incoming',
                        'badge' => $waiting,
                        'badgeColour' => 'danger',
                    ],
                    ['label' => 'Active', 'route' => 'seller.order.active', 'active' => 'seller.order.active'],
                    ['label' => 'Completed', 'route' => 'seller.order.completed', 'active' => 'seller.order.completed'],
                    ['label' => 'Refund requests', 'route' => 'seller.order.refunds', 'active' => 'seller.order.refunds'],
                ],
            ],
            // Products and services each get their own group, per store type.
            ...app(CatalogMenuItems::class)->for($seller),
            ...app(ServiceMenuItems::class)->for($seller),
            ['heading' => 'Shop'],
            [
                'label' => 'My store',
                'icon' => 'client',
                'active' => 'seller.store.*',
                'children' => [
                    ['label' => 'Profile', 'route' => 'seller.store.profile', 'active' => 'seller.store.profile'],
                    ['label' => 'Storefront', 'route' => 'seller.store.storefront', 'active' => 'seller.store.storefront'],
                    ['label' => 'Timings & holidays', 'route' => 'seller.store.timings', 'active' => 'seller.store.timings'],
                    ['label' => 'Delivery zone', 'route' => 'seller.store.zone', 'active' => 'seller.store.zone'],
                    ['label' => 'Sales coverage', 'route' => 'seller.store.coverage', 'active' => 'seller.store.coverage'],
                ],
            ],
            [
                'label' => 'Reviews',
                'route' => 'seller.review.index',
                'icon' => 'bookmark',
                'active' => 'seller.review.*',
            ],
            [
                'label' => 'Marketing',
                'icon' => 'bonus-kit',
                'active' => 'seller.coupon.*',
                'children' => [
                    ['label' => 'Coupons', 'route' => 'seller.coupon.index', 'active' => 'seller.coupon.*'],
                ],
            ],
            [
                'label' => 'Earnings',
                'icon' => 'charts',
                'active' => 'seller.payout.*',
                'children' => [
                    ['label' => 'Summary', 'route' => 'seller.payout.index', 'active' => 'seller.payout.index'],
                    ['label' => 'Statements', 'route' => 'seller.payout.statements', 'active' => 'seller.payout.statements'],
                ],
            ],
            [
                'label' => 'Wallet',
                'icon' => 'price',
                'active' => 'seller.wallet.*',
                'children' => [
                    ['label' => 'Balance & ledger', 'route' => 'seller.wallet.index', 'active' => 'seller.wallet.index'],
                    ['label' => 'Withdrawals', 'route' => 'seller.wallet.withdrawals', 'active' => ['seller.wallet.withdrawals', 'seller.wallet.withdraw']],
                    ['label' => 'Bank details', 'route' => 'seller.wallet.bank', 'active' => 'seller.wallet.bank'],
                ],
            ],
            [
                'label' => 'Subscription',
                'route' => 'seller.subscription.index',
                'icon' => 'subscribe',
                'active' => 'seller.subscription.*',
            ],
            ['heading' => 'Account'],
            [
                'label' => 'Shop QR Code',
                'route' => 'seller.shop-qr',
                'icon' => 'widget',
                'active' => 'seller.shop-qr',
            ],
            ...$this->accountItems(),
        ];
    }

    /** What a pending, rejected or suspended store sees: only what it may do. */
    /** Store Management (requirement 4): one group, two entries; View / Edit / Publish live on the list. */
    private function storeManagement(): array
    {
        return [
            ['heading' => 'Store Management'],
            [
                'label' => 'Store Management',
                'icon' => 'project',
                'active' => 'seller.stores.*',
                'children' => [
                    ['label' => 'All Stores', 'route' => 'seller.stores.index', 'active' => ['seller.stores.index', 'seller.stores.show']],
                    ['label' => 'Add Store', 'route' => 'seller.stores.create', 'active' => 'seller.stores.create'],
                ],
            ],
        ];
    }

    private function restrictedMenu(): array
    {
        return [
            ...$this->storeManagement(),
            ['heading' => 'Account'],
            [
                'label' => 'Account status',
                'route' => 'seller.status',
                'icon' => 'activity',
                'active' => 'seller.status',
            ],
            ...$this->accountItems(),
        ];
    }

    /** Shown whatever the status, because KYC is how a seller gets approved. */
    private function accountItems(): array
    {
        return [
            [
                'label' => 'KYC documents',
                'route' => 'seller.kyc',
                'icon' => 'authenticate',
                'active' => 'seller.kyc',
            ],
            [
                'label' => 'Profile',
                'route' => 'seller.account',
                'icon' => 'user',
                'active' => 'seller.account',
            ],
            [
                'label' => 'Support',
                'route' => 'seller.support',
                'icon' => 'chat',
                'active' => 'seller.support',
            ],
        ];
    }

    /**
     * Orders waiting on this store, or null when there are none — the sidebar
     * renders no badge for null, so "0" never sits there looking like an alert.
     *
     * Counted only for a store that can trade, and only once the queue screen
     * exists: a badge pointing at an unbuilt route would be a dead number. The
     * seller id comes from the record the panel already loaded, never a URL.
     */
    private function waitingBadge(Seller $seller): ?string
    {
        if (! Route::has('seller.order.incoming') || $seller->getKey() === null) {
            return null;
        }

        $waiting = $this->orders->awaitingSellerCount((int) $seller->getKey());

        return $waiting > 0 ? (string) $waiting : null;
    }
}
