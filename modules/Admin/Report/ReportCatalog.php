<?php

declare(strict_types=1);

namespace Modules\Admin\Report;

/**
 * Every admin report, once. The sidebar, the tabs across each report and the
 * overview's report cards all read this list, so adding a report is one row.
 */
final class ReportCatalog
{
    /** @return list<array{key: string, label: string, route: string, icon: string, sprite: string, tone: string, about: string}> */
    public static function all(): array
    {
        return [
            ['key' => 'overview', 'label' => 'Overview', 'route' => 'admin.report.overview', 'icon' => 'fa-gauge-high', 'sprite' => 'reports', 'tone' => 'primary',
                'about' => 'Revenue, orders and growth at a glance, with the daily trend.'],
            ['key' => 'sales', 'label' => 'Sales by store', 'route' => 'admin.report.sales', 'icon' => 'fa-store', 'sprite' => 'charts', 'tone' => 'info',
                'about' => 'GMV, commission and what each store is owed.'],
            ['key' => 'commission', 'label' => 'Commission', 'route' => 'admin.report.commission', 'icon' => 'fa-percent', 'sprite' => 'price', 'tone' => 'success',
                'about' => 'Every delivered order and completed booking, with the commission it earned.'],
            ['key' => 'subscriptions', 'label' => 'Subscriptions', 'route' => 'admin.report.subscriptions', 'icon' => 'fa-crown', 'sprite' => 'subscribe', 'tone' => 'warning',
                'about' => 'Plan revenue, running plans and renewals coming up.'],
            ['key' => 'sellers', 'label' => 'Sellers', 'route' => 'admin.report.sellers', 'icon' => 'fa-user-tie', 'sprite' => 'user', 'tone' => 'secondary',
                'about' => 'Each store’s catalog, sales, commission and plan.'],
            ['key' => 'customers', 'label' => 'Customers', 'route' => 'admin.report.customers', 'icon' => 'fa-users', 'sprite' => 'contact', 'tone' => 'danger',
                'about' => 'Who is buying, how much, and from which stores. Orders only, not bookings.'],
            ['key' => 'products', 'label' => 'Products', 'route' => 'admin.report.products', 'icon' => 'fa-box-open', 'sprite' => 'package', 'tone' => 'dark',
                'about' => 'Best sellers by units, revenue and commission. Products and food, not services.'],
            // Requirement 12.3.
            ['key' => 'category-sales', 'label' => 'Category sales', 'route' => 'admin.report.category-sales', 'icon' => 'fa-shapes', 'sprite' => 'charts', 'tone' => 'primary',
                'about' => 'Sales and commission by marketplace category, bookings included.'],
            ['key' => 'bookings', 'label' => 'Bookings', 'route' => 'admin.report.bookings', 'icon' => 'fa-calendar-check', 'sprite' => 'calendar', 'tone' => 'info',
                'about' => 'Service bookings by status, with earned and estimated commission.'],
            ['key' => 'refunds', 'label' => 'Refunds', 'route' => 'admin.report.refunds', 'icon' => 'fa-rotate-left', 'sprite' => 'price', 'tone' => 'danger',
                'about' => 'Refund requests and money returned online.'],
            ['key' => 'settlements', 'label' => 'Settlements', 'route' => 'admin.report.settlements', 'icon' => 'fa-file-invoice', 'sprite' => 'reports', 'tone' => 'success',
                'about' => 'Store-wise weekly settlements and what was paid.'],
        ];
    }
}
