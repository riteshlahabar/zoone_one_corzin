<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Models\Seller;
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
 */
final class SellerMenu
{
    /** @return list<array<string, mixed>> */
    public function for(?Seller $seller): array
    {
        $canTrade = $seller !== null && $seller->status->canTrade();

        return $this->prune($canTrade ? $this->tradingMenu() : $this->restrictedMenu());
    }

    /** The full menu, for an approved store. */
    private function tradingMenu(): array
    {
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
                'active' => 'seller.orders.*',
                'children' => [
                    ['label' => 'Incoming', 'route' => 'seller.orders.incoming', 'active' => 'seller.orders.incoming'],
                    ['label' => 'Active', 'route' => 'seller.orders.active', 'active' => 'seller.orders.active'],
                    ['label' => 'Completed', 'route' => 'seller.orders.completed', 'active' => 'seller.orders.completed'],
                ],
            ],
            [
                'label' => 'Catalog',
                'icon' => 'package',
                'active' => 'seller.items.*',
                'children' => [
                    ['label' => 'All items', 'route' => 'seller.items.index', 'active' => 'seller.items.index'],
                    ['label' => 'Add item', 'route' => 'seller.items.create', 'active' => 'seller.items.create'],
                    ['label' => 'Stock & price', 'route' => 'seller.items.stock', 'active' => 'seller.items.stock'],
                ],
            ],
            ['heading' => 'Shop'],
            [
                'label' => 'My store',
                'icon' => 'client',
                'active' => 'seller.store.*',
                'children' => [
                    ['label' => 'Profile', 'route' => 'seller.store.profile', 'active' => 'seller.store.profile'],
                    ['label' => 'Timings', 'route' => 'seller.store.timings', 'active' => 'seller.store.timings'],
                    ['label' => 'Delivery zone', 'route' => 'seller.store.zone', 'active' => 'seller.store.zone'],
                ],
            ],
            [
                'label' => 'Earnings',
                'icon' => 'charts',
                'active' => 'seller.payouts.*',
                'children' => [
                    ['label' => 'Summary', 'route' => 'seller.payouts.index', 'active' => 'seller.payouts.index'],
                    ['label' => 'Statements', 'route' => 'seller.payouts.statements', 'active' => 'seller.payouts.statements'],
                ],
            ],
            ['heading' => 'Account'],
            ...$this->accountItems(),
        ];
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
