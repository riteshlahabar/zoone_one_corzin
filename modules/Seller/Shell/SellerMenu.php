<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Models\Seller;
use Modules\Seller\Access\PanelGate;

/**
 * The seller sidebar, as data for the shared Cuba partial.
 *
 * Four rules decide what a seller sees:
 *
 *  1. Status. Only an approved store may trade, so a pending or rejected seller
 *     is shown the two things it may actually do — KYC and its approval status —
 *     rather than a full menu that 403s on every click.
 *  2. Existence. An item whose route is not registered yet is dropped, so the
 *     panel stays usable while the remaining screens are still being built.
 *  3. Business type. The open store's type picks the selling groups
 *     (OrderMenuItems, TableBookingMenuItems, LodgingMenuItems, CatalogMenuItems,
 *     ServiceMenuItems) and the wording
 *     (StoreWords); the rest of Shop and Account is the same for all.
 *  4. Permission. A staff user keeps only the items it may open (PanelGate), so
 *     an item needs no check of its own here.
 *
 * Route names follow docs/rules/naming.md: `panel.module.action`, with the
 * module singular — `seller.order.incoming`, matching `admin.seller.index`.
 */
final class SellerMenu
{
    public function __construct(
        private readonly PanelGate $gate,
        private readonly SellerMenuPruner $pruner = new SellerMenuPruner,
    ) {}

    /**
     * @param  bool  $mayTrade  SellerPanelAccess::allowsStore() — approved, with KYC
     *                          verified or being checked again — from the caller.
     * @return list<array<string, mixed>>
     */
    public function for(?Seller $seller, bool $mayTrade): array
    {
        return $this->pruner->prune(
            $seller !== null && $mayTrade ? $this->tradingMenu($seller) : $this->restrictedMenu(),
            $this->gate->isStaff() ? $this->gate->mayOpen(...) : null,
        );
    }

    /** The full menu, for an approved store. */
    private function tradingMenu(Seller $seller): array
    {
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
            // Orders, products and services each decide by the store's type.
            ...app(OrderMenuItems::class)->for($seller),
            ...app(TableBookingMenuItems::class)->for($seller),
            ...app(CatalogMenuItems::class)->for($seller),
            ...app(ServiceMenuItems::class)->for($seller),
            ...app(LodgingMenuItems::class)->for($seller),
            ['heading' => 'Shop'],
            [
                'label' => 'My store',
                'icon' => 'client',
                'active' => 'seller.store.*',
                'children' => [
                    ['label' => 'Profile', 'route' => 'seller.store.profile', 'active' => 'seller.store.profile'],
                    ['label' => 'Storefront', 'route' => 'seller.store.storefront', 'active' => 'seller.store.storefront'],
                    ['label' => 'Timings & holidays', 'route' => 'seller.store.timings', 'active' => 'seller.store.timings'],
                    // Nothing is delivered from a pickup-only store: its own city sees it.
                    ...($seller->isPickupOnly() ? [] : [['label' => StoreWords::for($seller)->areas, 'route' => 'seller.store.coverage', 'active' => 'seller.store.coverage']]),
                ],
            ],
            [
                'label' => 'Reviews',
                'route' => 'seller.review.index',
                'icon' => 'bookmark',
                'active' => 'seller.review.*',
            ],
            ...(StoreCoupons::offered($seller) ? [[
                'label' => 'Marketing',
                'icon' => 'bonus-kit',
                'active' => 'seller.coupon.*',
                'children' => [
                    ['label' => 'Coupons', 'route' => 'seller.coupon.index', 'active' => 'seller.coupon.*'],
                ],
            ]] : []),
            [
                'label' => 'Earnings',
                'icon' => 'charts',
                'active' => 'seller.payout.*',
                'children' => [
                    ['label' => 'Summary', 'route' => 'seller.payout.index', 'active' => 'seller.payout.index'],
                    // The statement lists orders only: a service store sees it while it has any.
                    ...(app(StoreTrades::class)->takesOrders($seller) ? [['label' => 'Statements', 'route' => 'seller.payout.statements', 'active' => 'seller.payout.statements']] : []),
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
            [
                'label' => 'Staff',
                'route' => 'seller.staff.index',
                'icon' => 'social',
                'active' => 'seller.staff.*',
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
                'label' => 'Change password',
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
}
