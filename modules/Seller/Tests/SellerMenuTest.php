<?php

declare(strict_types=1);

namespace Modules\Seller\Tests;

use App\Enums\SellerStatus;
use App\Models\Seller;
use Illuminate\Support\Facades\Route;
use Modules\Seller\Shell\SellerMenu;
use Tests\TestCase;

/**
 * Smoke cover for the seller sidebar: status decides what a store may see, and
 * an unbuilt screen never appears as a dead link.
 */
final class SellerMenuTest extends TestCase
{
    private SellerMenu $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->menu = new SellerMenu();
    }

    public function test_an_approved_store_sees_the_trading_groups(): void
    {
        $this->registerRoutes([
            'seller.dashboard', 'seller.orders.incoming', 'seller.orders.active',
            'seller.orders.completed', 'seller.items.index', 'seller.items.create',
            'seller.items.stock', 'seller.store.profile', 'seller.store.timings',
            'seller.store.zone', 'seller.payouts.index', 'seller.payouts.statements',
            'seller.kyc', 'seller.account',
        ]);

        $labels = $this->labels($this->menu->for($this->seller(SellerStatus::Approved)));

        $this->assertSame(
            ['Dashboard', 'Orders', 'Catalog', 'My store', 'Earnings', 'KYC documents', 'Profile'],
            $labels,
        );
    }

    public function test_a_pending_store_sees_only_what_it_may_act_on(): void
    {
        $this->registerRoutes(['seller.dashboard', 'seller.status', 'seller.kyc', 'seller.account']);

        $labels = $this->labels($this->menu->for($this->seller(SellerStatus::Pending)));

        $this->assertSame(['Approval status', 'KYC documents', 'Profile'], $labels);
        $this->assertNotContains('Orders', $labels);
    }

    public function test_a_suspended_store_is_treated_like_a_pending_one(): void
    {
        $this->registerRoutes(['seller.status', 'seller.kyc', 'seller.account']);

        $this->assertNotContains(
            'Catalog',
            $this->labels($this->menu->for($this->seller(SellerStatus::Suspended))),
        );
    }

    public function test_an_account_with_no_store_still_reaches_its_status_page(): void
    {
        $this->registerRoutes(['seller.status', 'seller.kyc', 'seller.account']);

        $this->assertContains('Approval status', $this->labels($this->menu->for(null)));
    }

    public function test_unbuilt_screens_are_dropped_rather_than_shown_as_dead_links(): void
    {
        // Only the dashboard exists: no Orders group, and no heading left behind.
        $this->registerRoutes(['seller.dashboard']);

        $menu = $this->menu->for($this->seller(SellerStatus::Approved));

        $this->assertSame(['Dashboard'], $this->labels($menu));
        $this->assertSame(['Store'], $this->headings($menu));
    }

    public function test_a_group_survives_on_the_children_that_do_exist(): void
    {
        $this->registerRoutes(['seller.dashboard', 'seller.orders.incoming']);

        $orders = collect($this->menu->for($this->seller(SellerStatus::Approved)))
            ->firstWhere('label', 'Orders');

        $this->assertNotNull($orders);
        $this->assertSame(['Incoming'], array_column($orders['children'], 'label'));
        $this->assertSame('seller.orders.incoming', $orders['route']);
    }

    private function seller(SellerStatus $status): Seller
    {
        $seller = new Seller();
        $seller->status = $status;

        return $seller;
    }

    /** @param  list<string>  $names */
    private function registerRoutes(array $names): void
    {
        foreach ($names as $name) {
            Route::get('test/'.$name, fn () => '')->name($name);
        }

        // Names registered after boot are absent from the lookup table until rebuilt.
        Route::getRoutes()->refreshNameLookups();
    }

    /** @param  list<array<string, mixed>>  $menu */
    private function labels(array $menu): array
    {
        return array_values(array_map(
            fn (array $item) => $item['label'],
            array_filter($menu, fn (array $item) => ! isset($item['heading'])),
        ));
    }

    /** @param  list<array<string, mixed>>  $menu */
    private function headings(array $menu): array
    {
        return array_values(array_map(
            fn (array $item) => $item['heading'],
            array_filter($menu, fn (array $item) => isset($item['heading'])),
        ));
    }
}
