<?php

declare(strict_types=1);

namespace Modules\Admin\Navigation;

use App\Repositories\Contracts\SellerRepositoryContract;

/**
 * The admin sidebar, as data. Only screens that exist are listed — a menu entry
 * pointing at an unbuilt route would 404, so later modules are added with their
 * screens, not ahead of them.
 */
final class AdminMenu
{
    public function __construct(private readonly SellerRepositoryContract $sellers) {}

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

            ['heading' => 'Marketplace'],
            [
                'label' => 'Sellers',
                'route' => 'admin.seller.index',
                'icon' => 'user',
                'active' => 'admin.seller.*',
                'badge' => $this->pendingBadge(),
                'badgeColour' => 'warning',
            ],
        ];
    }

    /** Pending applications waiting on a decision, or null when there are none. */
    private function pendingBadge(): ?string
    {
        $pending = $this->sellers->pendingKycCount();

        return $pending > 0 ? (string) $pending : null;
    }
}
