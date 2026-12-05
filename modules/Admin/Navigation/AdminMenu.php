<?php

declare(strict_types=1);

namespace Modules\Admin\Navigation;

use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;

/**
 * The admin sidebar, as data. Only screens that exist are listed — a menu entry
 * pointing at an unbuilt route would 404, so later modules are added with their
 * screens, not ahead of them.
 */
final class AdminMenu
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly ItemRepositoryContract $items,
        private readonly OrderRepositoryContract $orders,
        private readonly PayoutRepositoryContract $payouts,
    ) {}

    /** @return list<array<string, mixed>> */
    public function items(): array
    {
        return [
            ['heading' => 'Dashboard'],
            [
                'label' => 'Dashboard',
                'route' => 'admin.dashboard',
                'icon' => 'home',
                'active' => 'admin.dashboard',
            ],

            ['heading' => 'Catalog'],
            [
                'label' => 'Super Categories',
                'route' => 'admin.super-category.index',
                'icon' => 'widget',
                'active' => 'admin.super-category.*',
            ],
            [
                'label' => 'Categories',
                'route' => 'admin.category.index',
                'icon' => 'file',
                'active' => 'admin.category.*',
            ],

            [
                'label' => 'Catalog',
                'route' => 'admin.item.index',
                'icon' => 'box',
                'active' => 'admin.item.*',
                'badge' => $this->moderationBadge(),
                'badgeColour' => 'warning',
            ],

            ['heading' => 'Marketplace'],
            [
                'label' => 'Sellers',
                'route' => 'admin.seller.index',
                'icon' => 'user',
                'active' => 'admin.seller.*',
                'badge' => $this->pendingBadge(),
                'badgeColour' => 'warning',
            ],
            [
                'label' => 'Orders',
                'route' => 'admin.order.index',
                'icon' => 'shopping-bag',
                'active' => 'admin.order.*',
                'badge' => $this->refundBadge(),
                'badgeColour' => 'danger',
            ],

            ['heading' => 'Money'],
            [
                'label' => 'Commission',
                'route' => 'admin.commission.index',
                'icon' => 'tag',
                'active' => 'admin.commission.*',
            ],
            [
                'label' => 'Settlements',
                'route' => 'admin.payout.index',
                'icon' => 'credit-card',
                'active' => 'admin.payout.*',
                'badge' => $this->unpaidBadge(),
                'badgeColour' => 'warning',
            ],

            ['heading' => 'People'],
            [
                'label' => 'Customers',
                'route' => 'admin.customer.index',
                'icon' => 'users',
                'active' => 'admin.customer.*',
            ],

            ['heading' => 'System'],
            [
                'label' => 'Sales report',
                'route' => 'admin.report.sales',
                'icon' => 'charts',
                'active' => 'admin.report.*',
            ],
            [
                'label' => 'System settings',
                'route' => 'admin.setting.index',
                'icon' => 'settings',
                'active' => 'admin.setting.*',
            ],
        ];
    }

    /** Pending applications waiting on a decision, or null when there are none. */
    private function pendingBadge(): ?string
    {
        $pending = $this->sellers->pendingKycCount();

        return $pending > 0 ? (string) $pending : null;
    }

    /**
     * Dead orders still holding the customer's money. Red rather than amber:
     * every one of these is money the marketplace owes somebody today, and the
     * console is the only place it can be sent back from.
     */
    private function refundBadge(): ?string
    {
        $owed = $this->orders->awaitingRefundCount();

        return $owed > 0 ? (string) $owed : null;
    }

    /**
     * Settlements built and not yet sent. Amber, not red: unlike a refund, the
     * money is owed to a store on an agreed cycle rather than overdue the
     * moment the row appears.
     */
    private function unpaidBadge(): ?string
    {
        $unpaid = $this->payouts->pendingCount();

        return $unpaid > 0 ? (string) $unpaid : null;
    }

    /** Catalog rows a seller has submitted and nobody has decided on yet. */
    private function moderationBadge(): ?string
    {
        $pending = $this->items->pendingReviewCount();

        return $pending > 0 ? (string) $pending : null;
    }
}
