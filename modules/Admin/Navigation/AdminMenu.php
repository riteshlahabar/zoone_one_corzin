<?php

declare(strict_types=1);

namespace Modules\Admin\Navigation;

use App\Repositories\Contracts\ItemRepositoryContract;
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
                'label' => 'Booking questions',
                'route' => 'admin.booking-question.index',
                'icon' => 'faq',
                'active' => 'admin.booking-question.*',
            ],

            [
                'label' => 'Catalog',
                'route' => 'admin.item.index',
                'icon' => 'board',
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
                'icon' => 'ecommerce',
                'active' => 'admin.order.*',
            ],

            ['heading' => 'Money'],
            [
                'label' => 'Commission',
                'route' => 'admin.commission.index',
                'icon' => 'price',
                'active' => 'admin.commission.*',
            ],
            [
                'label' => 'Settlements',
                'route' => 'admin.payout.index',
                'icon' => 'bonus-kit',
                'active' => 'admin.payout.*',
                'badge' => $this->unpaidBadge(),
                'badgeColour' => 'warning',
            ],

            ['heading' => 'People'],
            [
                'label' => 'Customers',
                'route' => 'admin.customer.index',
                'icon' => 'contact',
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
                'icon' => 'form',
                // Not 'admin.setting.*': mail has its own entry below, and a
                // wildcard here would light both rows on the mail screen.
                'active' => 'admin.setting.index',
            ],
            [
                'label' => 'Mail settings',
                'route' => 'admin.setting.mail',
                'icon' => 'email',
                'active' => 'admin.setting.mail',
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
     * Settlements built and not yet sent. Amber: the money is owed to a store
     * on an agreed cycle rather than overdue the moment the row appears.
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
