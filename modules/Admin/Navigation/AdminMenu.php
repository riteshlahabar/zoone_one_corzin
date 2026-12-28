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
        $waitingStores = $this->badges->storePublishBadge();
        $vendorWork = (int) $pendingSellers + (int) $waitingStores;

        return [
            // Point 59's groups, with only screens that exist: menus for modules not
            // built or not approved yet (Add Vendor, Stores, Brands, Service Bookings,
            // Complaints, Vendor Support, Roles and Permissions) are added with them.
            ['heading' => 'Dashboard'],
            [
                'label' => 'Dashboard',
                'route' => 'admin.dashboard',
                'icon' => 'home',
                'active' => 'admin.dashboard',
            ],

            ['heading' => 'Vendor Management'],
            [
                'label' => 'Vendors',
                'icon' => 'user',
                'active' => ['admin.vendor.*', 'admin.seller.*'],
                'badge' => $vendorWork > 0 ? (string) $vendorWork : null,
                'badgeColour' => 'warning',
                'children' => [
                    ['label' => 'All Vendors', 'route' => 'admin.vendor.index', 'active' => ['admin.vendor.index', 'admin.vendor.review', 'admin.vendor.listings']],
                    // Disabled 16-12-2026 at the owner's request:
                    // ['label' => 'Add Vendor', 'route' => 'admin.vendor.create', 'active' => 'admin.vendor.create'],
                    [
                        'label' => 'Pending Approvals',
                        'route' => 'admin.vendor.index',
                        'params' => ['f' => ['status' => 'pending']],
                        'badge' => $pendingSellers,
                        'badgeColour' => 'warning',
                    ],
                    ['label' => 'Stores', 'route' => 'admin.seller.index', 'badge' => $waitingStores, 'badgeColour' => 'warning',
                        'active' => ['admin.seller.index', 'admin.seller.review', 'admin.seller.zone', 'admin.seller.commission', 'admin.seller.listings', 'admin.seller.listing']],
                    [
                        'label' => 'Deactivated stores',
                        'route' => 'admin.seller.inactive',
                        'active' => 'admin.seller.inactive',
                        'badge' => $this->badges->inactiveBadge(),
                        'badgeColour' => 'danger',
                    ],
                ],
            ],

            // Point 99: categories, subcategories, dynamic attributes and, since
            // 21-12-2026, the products waiting for approval. Listings are
            // monitored under Vendor Details → Vendor Listings.
            ['heading' => 'Marketplace Management'],
            [
                'label' => 'Product Approvals',
                'route' => 'admin.product-approval.index',
                'icon' => 'ecommerce',
                'active' => 'admin.product-approval.*',
                'badge' => $this->badges->productBadge(),
                'badgeColour' => 'warning',
            ],
            [
                'label' => 'Marketplace Categories',
                'route' => 'admin.category.index',
                'icon' => 'file',
                'active' => 'admin.category.*',
            ],
            [
                'label' => 'Subcategories',
                'route' => 'admin.subcategory.index',
                'icon' => 'layout',
                'active' => 'admin.subcategory.*',
            ],
            [
                'label' => 'Dynamic Attributes',
                'route' => 'admin.attribute.index',
                'icon' => 'form',
                'active' => 'admin.attribute.*',
            ],
            [
                'label' => 'Selling Units',
                'route' => 'admin.selling-unit.index',
                'icon' => 'package',
                'active' => 'admin.selling-unit.*',
            ],

            ['heading' => 'Subscription Management'],
            [
                'label' => 'Subscriptions',
                'icon' => 'subscribe',
                'active' => 'admin.subscription.*',
                'badge' => $pendingPlans,
                'badgeColour' => 'warning',
                'children' => [
                    ['label' => 'Subscription Plans', 'route' => 'admin.subscription.plan.index', 'active' => 'admin.subscription.plan.*'],
                    ['label' => 'Plan Coupons', 'route' => 'admin.subscription.coupon.index', 'active' => 'admin.subscription.coupon.*'],
                    [
                        'label' => 'Vendor Subscriptions',
                        'route' => 'admin.subscription.index',
                        'active' => ['admin.subscription.index', 'admin.subscription.show'],
                        'badge' => $pendingPlans,
                        'badgeColour' => 'warning',
                    ],
                ],
            ],

            ['heading' => 'Commission Management'],
            [
                'label' => 'Commission Settings',
                'route' => 'admin.commission.index',
                'icon' => 'price',
                'active' => 'admin.commission.*',
            ],

            ['heading' => 'Order Management'],
            [
                'label' => 'Orders',
                'icon' => 'ecommerce',
                'active' => ['admin.order.*', 'admin.booking.*', 'admin.table-booking.*'],
                'children' => [
                    ['label' => 'All Orders', 'route' => 'admin.order.index', 'active' => ['admin.order.index', 'admin.order.show']],
                    ['label' => 'Product Orders', 'route' => 'admin.order.index', 'params' => ['f' => ['business_type' => 'product']]],
                    ['label' => 'Food Orders', 'route' => 'admin.order.index', 'params' => ['f' => ['business_type' => 'food']]],
                    ['label' => 'Service Bookings', 'route' => 'admin.booking.index', 'active' => ['admin.booking.index', 'admin.booking.show']],
                    ['label' => 'Table Bookings', 'route' => 'admin.table-booking.index', 'active' => 'admin.table-booking.*'],
                ],
            ],

            ['heading' => 'Finance Management'],
            [
                'label' => 'Settlements',
                'route' => 'admin.payout.index',
                'icon' => 'bonus-kit',
                'active' => 'admin.payout.*',
                'badge' => $this->badges->unpaidBadge(),
                'badgeColour' => 'warning',
            ],
            [
                'label' => 'Refunds',
                'route' => 'admin.refund.index',
                'icon' => 'support-tickets',
                'active' => 'admin.refund.*',
                'badge' => $this->badges->refundBadge(),
                'badgeColour' => 'danger',
            ],
            [
                'label' => 'Vendor Earnings',
                'icon' => 'price',
                'active' => 'admin.wallet.*',
                'children' => [
                    ['label' => 'Transactions', 'route' => 'admin.wallet.ledger', 'active' => ['admin.wallet.ledger', 'admin.wallet.adjust']],
                    ['label' => 'Withdrawals', 'route' => 'admin.wallet.withdrawals', 'active' => 'admin.wallet.withdrawals'],
                    ['label' => 'Bank accounts', 'route' => 'admin.wallet.bank', 'active' => 'admin.wallet.bank'],
                ],
            ],

            ['heading' => 'Customer Management'],
            [
                'label' => 'All Customers',
                'route' => 'admin.customer.index',
                'icon' => 'contact',
                'active' => 'admin.customer.*',
            ],

            ['heading' => 'Website Management'],
            [
                'label' => 'Banners',
                'route' => 'admin.banner.index',
                'icon' => 'gallery',
                'active' => 'admin.banner.*',
            ],
            [
                'label' => 'Page Banners',
                'route' => 'admin.page-banner.index',
                'icon' => 'layout',
                'active' => 'admin.page-banner.*',
            ],
            [
                'label' => 'Nearby Places',
                'route' => 'admin.place.index',
                'icon' => 'maps',
                'active' => 'admin.place.*',
            ],
            [
                'label' => 'Pages',
                'route' => 'admin.cms.index',
                'icon' => 'blog',
                'active' => 'admin.cms.*',
            ],
            ['label' => 'Header and Footer', 'route' => 'admin.setting.business', 'icon' => 'landing-page', 'active' => 'admin.setting.business'],
            ['label' => 'SEO Settings', 'route' => 'admin.setting.seo', 'icon' => 'search', 'active' => 'admin.setting.seo'],

            ['heading' => 'Reviews and Marketing'],
            [
                'label' => 'Reviews and Ratings',
                'route' => 'admin.review.index',
                'icon' => 'bookmark',
                'active' => 'admin.review.*',
                'badge' => $this->badges->reviewBadge(),
                'badgeColour' => 'warning',
            ],
            [
                'label' => 'Store Coupons',
                'route' => 'admin.coupon.index',
                'icon' => 'bonus-kit',
                'active' => 'admin.coupon.*',
            ],

            ['heading' => 'Reports'],
            ...$this->reportItems(),

            // Requirement 10.4: support tickets.
            ['heading' => 'Support'],
            [
                'label' => 'Support Tickets',
                'route' => 'admin.support.index',
                'icon' => 'chat',
                'active' => 'admin.support.*',
            ],

            ['heading' => 'Settings'],
            [
                'label' => 'Booking Questions',
                'route' => 'admin.booking-question.index',
                'icon' => 'knowledgebase',
                'active' => 'admin.booking-question.*',
            ],
            [
                'label' => 'General Settings',
                'route' => 'admin.setting.index',
                'icon' => 'form',
                'active' => 'admin.setting.index',
            ],
            [
                'label' => 'Notification Settings',
                'route' => 'admin.setting.mail',
                'icon' => 'email',
                'active' => 'admin.setting.mail',
            ],
            ['label' => 'WhatsApp', 'route' => 'admin.setting.whatsapp', 'icon' => 'chat', 'active' => 'admin.setting.whatsapp'],
            [
                'label' => 'Tax Settings',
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
                'label' => 'Review Settings',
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
