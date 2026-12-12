<?php

declare(strict_types=1);

namespace Modules\Admin\Navigation;

use Modules\Admin\Report\ReportCatalog;

/**
 * The admin sidebar, as data. Only screens that exist are listed — a menu entry
 * pointing at an unbuilt route would 404, so later modules are added with their
 * screens, not ahead of them.
 */
final class AdminMenu
{
    public function __construct(private readonly AdminMenuBadges $badges) {}

    /** @return list<array<string, mixed>> */
    public function items(): array
    {
        $pendingPlans = $this->badges->subscriptionBadge();
        $pendingSellers = $this->badges->pendingBadge();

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
                'label' => 'Categories',
                'route' => 'admin.category.index',
                'icon' => 'file',
                'active' => 'admin.category.*',
            ],
            [
                'label' => 'Dynamic Attributes',
                'route' => 'admin.attribute.index',
                'icon' => 'form',
                'active' => 'admin.attribute.*',
            ],
            [
                'label' => 'Booking questions',
                'route' => 'admin.booking-question.index',
                'icon' => 'faq',
                'active' => 'admin.booking-question.*',
            ],

            ['heading' => 'Marketplace'],
            [
                'label' => 'Catalogue',
                'icon' => 'ecommerce',
                'active' => 'admin.catalogue.*',
                'children' => [
                    ['label' => 'Products', 'route' => 'admin.catalogue.product', 'active' => 'admin.catalogue.product'],
                    ['label' => 'Food Items', 'route' => 'admin.catalogue.food', 'active' => 'admin.catalogue.food'],
                    ['label' => 'Services', 'route' => 'admin.catalogue.service', 'active' => 'admin.catalogue.service'],
                ],
            ],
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
                        'badge' => $this->badges->inactiveBadge(),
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
                'badge' => $this->badges->refundBadge(),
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
                'badge' => $this->badges->unpaidBadge(),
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
                'badge' => $this->badges->reviewBadge(),
                'badgeColour' => 'warning',
            ],
            [
                'label' => 'Seller coupons',
                'route' => 'admin.coupon.index',
                'icon' => 'bonus-kit',
                'active' => 'admin.coupon.*',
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
                'label' => 'Home banners',
                'route' => 'admin.banner.index',
                'icon' => 'gallery',
                'active' => 'admin.banner.*',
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
}
