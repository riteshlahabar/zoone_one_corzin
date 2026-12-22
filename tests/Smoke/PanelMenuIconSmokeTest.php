<?php

declare(strict_types=1);

namespace Tests\Smoke;

use Tests\TestCase;

/**
 * Every sidebar item names an icon that `public/assets/svg/icon-sprite.svg`
 * actually carries.
 *
 * A name the sprite does not have renders an empty `<use>`: no error, no
 * broken-image marker, just a blank where the icon should be. Six of the admin
 * panel's twelve were wrong that way until 08-12-2026 — `box`,
 * `shopping-bag`, `tag`, `credit-card`, `users` and `settings` are all
 * plausible names and not one of them exists in the Cuba sprite.
 *
 * Read from the source rather than from `items()`, so icons inside a
 * conditional branch — the seller's Bookings group, which only a Services
 * store sees — are covered too.
 *
 * The sidebar is `data-sidebar-layout="stroke-svg"`, so the stroke set is what
 * renders and what this asserts. The fill set is Cuba's alternate layout and
 * lacks twins for several stroke icons; that is the theme's inconsistency.
 *
 *   php artisan test --filter=PanelMenuIconSmokeTest
 */
final class PanelMenuIconSmokeTest extends TestCase
{
    public function test_every_admin_menu_icon_exists_in_the_sprite(): void
    {
        $this->assertIconsExist(base_path('modules/Admin/Navigation/AdminMenu.php'));
    }

    public function test_every_seller_menu_icon_exists_in_the_sprite(): void
    {
        $this->assertIconsExist(base_path('modules/Seller/Shell/SellerMenu.php'));
        // The Orders, Table Bookings, Catalog, Bookings and Services groups are built in their own files.
        $this->assertIconsExist(base_path('modules/Seller/Shell/OrderMenuItems.php'));
        $this->assertIconsExist(base_path('modules/Seller/Shell/TableBookingMenuItems.php'));
        $this->assertIconsExist(base_path('modules/Seller/Shell/CatalogMenuItems.php'));
        $this->assertIconsExist(base_path('modules/Seller/Shell/ServiceMenuItems.php'));
    }

    private function assertIconsExist(string $menuFile): void
    {
        $name = basename($menuFile, '.php');
        $sprite = (string) file_get_contents(public_path('assets/svg/icon-sprite.svg'));

        preg_match_all("/'icon' => '([a-z0-9-]+)'/", (string) file_get_contents($menuFile), $found);
        $icons = array_unique($found[1]);

        $this->assertNotEmpty($icons, "{$name} names no icons at all.");

        $missing = array_values(array_filter(
            $icons,
            fn (string $icon): bool => ! str_contains($sprite, 'id="stroke-'.$icon.'"'),
        ));

        $this->assertSame([], $missing, sprintf(
            '%s names %s, which the sprite does not carry — they render blank.',
            $name,
            implode(', ', $missing),
        ));
    }
}
