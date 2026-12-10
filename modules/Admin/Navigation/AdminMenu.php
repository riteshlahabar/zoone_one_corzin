<?php

declare(strict_types=1);

namespace Modules\Admin\Navigation;

use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerActivityRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use Modules\Admin\Report\ReportCatalog;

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
        private readonly SubscriptionRepositoryContract $subscriptions,
        private readonly SellerActivityRepositoryContract $activity,
        private readonly ReviewRepositoryContract $reviews,
        private readonly RefundRequestRepositoryContract $refunds,
    ) {}

    /** @return list<array<string, mixed>> */
    public function items(): array
    {
        $pendingPlans = $this->subscriptionBadge();
        $pendingSellers = $this->pendingBadge();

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
                'icon' => 'user',
                'active' => 'admin.seller.*',
                'badge' => $pendingSellers,
                'badgeColour' => 'warning',
                'children' => [
                    [
                        'label' => 'All sellers',
                        'route' => 'admin.seller.index',
                        'active' => ['admin.seller.index', 'admin.seller.review', 'admin.seller.zone', 'admin.seller.commission'],
                        'badge' => $pendingSellers,
                        'badgeColour' => 'warning',
                    ],
                    [
                        'label' => 'Deactivated',
                        'route' => 'admin.seller.inactive',
                        'active' => 'admin.seller.inactive',
                        'badge' => $this->inactiveBadge(),
                        'badgeColour' => 'danger',
                    ],
                ],
            ],
            [
                'label' => 'Orders',
                'route' => 'admin.order.index',
                'icon' => 'ecommerce',
                'active' => 'admin.order.*',
            ],
            [
                'label' => 'Refund requests',
                'route' => 'admin.refund.index',
                'icon' => 'support-tickets',
                'active' => 'admin.refund.*',
                'badge' => $this->refundBadge(),
                'badgeColour' => 'danger',
            ],

            ['heading' => 'Money'],
            [
                'label' => 'Commission',
                'route' => 'admin.commission.index',
                'icon' => 'price',
                'active' => 'admin.commission.*',
            ],
            [
                'label' => 'Subscriptions',
                'icon' => 'subscribe',
                'active' => 'admin.subscription.*',
                'badge' => $pendingPlans,
                'badgeColour' => 'warning',
                'children' => [
                    [
                        'label' => 'Seller requests',
                        'route' => 'admin.subscription.index',
                        'active' => ['admin.subscription.index', 'admin.subscription.show'],
                        'badge' => $pendingPlans,
                        'badgeColour' => 'warning',
                    ],
                    ['label' => 'Plans', 'route' => 'admin.subscription.plan.index', 'active' => 'admin.subscription.plan.*'],
                ],
            ],
            [
                'label' => 'Settlements',
                'route' => 'admin.payout.index',
                'icon' => 'bonus-kit',
                'active' => 'admin.payout.*',
                'badge' => $this->unpaidBadge(),
                'badgeColour' => 'warning',
            ],
            [
                'label' => 'Seller wallets',
                'icon' => 'price',
                'active' => 'admin.wallet.*',
                'children' => [
                    ['label' => 'Withdrawals', 'route' => 'admin.wallet.withdrawals', 'active' => 'admin.wallet.withdrawals'],
                    ['label' => 'Ledger', 'route' => 'admin.wallet.ledger', 'active' => ['admin.wallet.ledger', 'admin.wallet.adjust']],
                    ['label' => 'Bank accounts', 'route' => 'admin.wallet.bank', 'active' => 'admin.wallet.bank'],
                ],
            ],

            ['heading' => 'People'],
            [
                'label' => 'Customers',
                'route' => 'admin.customer.index',
                'icon' => 'contact',
                'active' => 'admin.customer.*',
            ],
            [
                'label' => 'Customer reviews',
                'route' => 'admin.review.index',
                'icon' => 'bookmark',
                'active' => 'admin.review.*',
                'badge' => $this->reviewBadge(),
                'badgeColour' => 'warning',
            ],

            ['heading' => 'Reports'],
            ...$this->reportItems(),

            ['heading' => 'System'],
            [
                'label' => 'System settings',
                'route' => 'admin.setting.index',
                'icon' => 'form',
                // Not 'admin.setting.*': mail has its own entry below, and a
                // wildcard here would light both rows on the mail screen.
                'active' => 'admin.setting.index',
            ],
            [
                'label' => 'Business settings',
                'route' => 'admin.setting.business',
                'icon' => 'landing-page',
                'active' => 'admin.setting.business',
            ],
            [
                'label' => 'Content pages',
                'route' => 'admin.cms.index',
                'icon' => 'blog',
                'active' => 'admin.cms.*',
            ],
            [
                'label' => 'Mail settings',
                'route' => 'admin.setting.mail',
                'icon' => 'email',
                'active' => 'admin.setting.mail',
            ],
            [
                'label' => 'GST rates',
                'route' => 'admin.gst.index',
                'icon' => 'price',
                'active' => 'admin.gst.*',
            ],
            [
                'label' => 'Pincodes',
                'route' => 'admin.pincode.index',
                'icon' => 'maps',
                'active' => 'admin.pincode.*',
            ],
            [
                'label' => 'Review settings',
                'route' => 'admin.setting.reviews',
                'icon' => 'knowledgebase',
                'active' => 'admin.setting.reviews',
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

    /** Plan requests waiting on a payment check, or null when there are none. */
    private function subscriptionBadge(): ?string
    {
        $pending = $this->subscriptions->pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }

    /**
     * One sidebar entry per report, read from ReportCatalog so the sidebar,
     * the report tabs and the overview cards can never list different reports.
     *
     * @return list<array<string, mixed>>
     */
    private function reportItems(): array
    {
        return array_map(fn (array $report): array => [
            'label' => $report['label'],
            'route' => $report['route'],
            'icon' => $report['sprite'],
            'active' => $report['route'],
        ], ReportCatalog::all());
    }

    /** Stores the inactivity sweep has taken out of trading, or null when none. */
    private function inactiveBadge(): ?string
    {
        $inactive = $this->activity->inactiveCount();

        return $inactive > 0 ? (string) $inactive : null;
    }

    /** Refund requests waiting on a decision, or null when none. */
    private function refundBadge(): ?string
    {
        $pending = $this->refunds->pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }

    /** 1–3★ reviews waiting for a decision, or null when none. */
    private function reviewBadge(): ?string
    {
        $pending = $this->reviews->pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }
}
