<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\ItemKind;
use App\Models\Seller;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\KycRequirement;
use App\Support\SellerItemKinds;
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
 * module singular — `seller.order.incoming`, matching `admin.item.index`.
 */
final class SellerMenu
{
    public function __construct(private readonly OrderRepositoryContract $orders) {}

    /**
     * @param  bool  $mayTrade  KycRequirement::allowsTrading() — approved AND
     *                          KYC verified — worked out by the caller.
     * @return list<array<string, mixed>>
     */
    public function for(?Seller $seller, bool $mayTrade): array
    {
        return $this->prune($seller !== null && $mayTrade ? $this->tradingMenu($seller) : $this->restrictedMenu());
    }

    /** The full menu, for an approved store. */
    private function tradingMenu(Seller $seller): array
    {
        $waiting = $this->waitingBadge($seller);

        return [
            ['heading' => 'Store'],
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
            ...$this->bookingItems($seller),
            [
                'label' => 'Catalog',
                'icon' => 'package',
                'active' => ['seller.item.*', 'seller.service.*'],
                'children' => [
                    ['label' => 'All items', 'route' => 'seller.item.index', 'active' => ['seller.item.index', 'seller.item.edit', 'seller.service.edit']],
                    ...$this->addItems($seller),
                    ['label' => 'Stock & price', 'route' => 'seller.item.stock', 'active' => 'seller.item.stock'],
                ],
            ],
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
            ...$this->accountItems(),
        ];
    }

    /**
     * One "Add" link per kind the store sells: a Both store gets both.
     *
     * @return list<array<string, mixed>>
     */
    private function addItems(Seller $seller): array
    {
        $links = [];

        if (SellerItemKinds::allows($seller, ItemKind::Product)) {
            $links[] = ['label' => 'Add item', 'route' => 'seller.item.create', 'active' => 'seller.item.create'];
        }

        if (SellerItemKinds::allows($seller, ItemKind::Service)) {
            $links[] = ['label' => 'Add service', 'route' => 'seller.service.create', 'active' => 'seller.service.create'];
        }

        return $links;
    }

    /**
     * Bookings, for a Services or Both store only. Decided by the
     * super-category's type, never by its slug.
     *
     * @return list<array<string, mixed>>
     */
    private function bookingItems(Seller $seller): array
    {
        if (! SellerItemKinds::allows($seller, ItemKind::Service)) {
            return [];
        }

        $waiting = app(BookingRepositoryContract::class)->sellerCounts((int) $seller->id)['incoming'] ?? 0;

        return [[
            'label' => 'Bookings',
            'icon' => 'calendar',
            // Enquiries sit under Bookings, so their screens keep this open too.
            'active' => ['seller.booking.*', 'seller.enquiry.*'],
            'badge' => $waiting > 0 ? (string) $waiting : null,
            'badgeColour' => 'danger',
            'children' => [
                ['label' => 'All bookings', 'route' => 'seller.booking.index', 'active' => ['seller.booking.index', 'seller.booking.show']],
                ['label' => 'Weekly slots', 'route' => 'seller.booking.slots', 'active' => 'seller.booking.slots'],
                ['label' => 'Enquiries', 'route' => 'seller.enquiry.index', 'active' => 'seller.enquiry.*'],
            ],
        ]];
    }

    /** What a pending, rejected or suspended store sees: only what it may do. */
    private function restrictedMenu(): array
    {
        return [
            ['heading' => 'Account'],
            [
                'label' => 'Approval status',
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

    /**
     * Drops items whose route does not exist yet, then any parent left with no
     * children and any heading left with nothing under it.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function prune(array $items): array
    {
        $kept = [];

        foreach ($items as $item) {
            if (isset($item['heading'])) {
                $kept[] = $item;

                continue;
            }

            if (! empty($item['children'])) {
                $children = array_values(array_filter(
                    $item['children'],
                    fn (array $child) => Route::has($child['route']),
                ));

                if ($children === []) {
                    continue;
                }

                $item['children'] = $children;
                $item['route'] ??= $children[0]['route'];
                $kept[] = $item;

                continue;
            }

            if (Route::has($item['route'])) {
                $kept[] = $item;
            }
        }

        return $this->dropEmptyHeadings($kept);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function dropEmptyHeadings(array $items): array
    {
        $kept = [];
        $count = count($items);

        foreach ($items as $index => $item) {
            $isTrailingHeading = isset($item['heading'])
                && ($index + 1 >= $count || isset($items[$index + 1]['heading']));

            if (! $isTrailingHeading) {
                $kept[] = $item;
            }
        }

        return $kept;
    }
}
