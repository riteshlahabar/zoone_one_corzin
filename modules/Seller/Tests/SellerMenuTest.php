<?php

declare(strict_types=1);

namespace Modules\Seller\Tests;

use App\Enums\BusinessType;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\Seller;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use Illuminate\Routing\RouteCollection;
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

        // No database here: a Food store's table badge reads no waiting requests.
        $this->mock(TableBookingRepositoryContract::class, fn ($mock) => $mock->shouldReceive('waitingCount')->andReturn(0));
        $this->menu = app(SellerMenu::class);
    }

    public function test_an_approved_store_sees_the_trading_groups(): void
    {
        $this->registerRoutes([
            'seller.dashboard', 'seller.order.incoming', 'seller.order.active',
            'seller.order.completed', 'seller.item.index', 'seller.item.create',
            'seller.item.stock', 'seller.store.profile', 'seller.store.timings',
            'seller.store.zone', 'seller.payout.index', 'seller.payout.statements',
            'seller.kyc', 'seller.account',
        ]);

        $labels = $this->labels($this->menu->for($this->seller(SellerStatus::Approved), mayTrade: true));

        $this->assertSame(
            ['Store Management', 'Dashboard', 'Orders', 'Catalog', 'My store', 'Reviews', 'Marketing', 'Earnings', 'Wallet', 'Subscription', 'Shop QR Code', 'Staff', 'KYC documents', 'Profile', 'Support'],
            $labels,
        );
    }

    /** A category with no type yet, like no category at all, reads as a product store. */
    public function test_a_store_without_a_business_type_gets_the_product_menu(): void
    {
        $seller = $this->seller(SellerStatus::Approved);
        $seller->setRelation('category', new Category);

        $this->assertSame(
            ['All items', 'Add item', 'Stock & price'],
            array_column($this->group($seller, 'Catalog')['children'], 'label'),
        );
    }

    public function test_a_food_store_reads_food_menu_over_the_same_routes(): void
    {
        $food = $this->seller(SellerStatus::Approved);
        $food->setRelation('category', (new Category)->forceFill(['business_type' => BusinessType::Food->value]));

        $menu = $this->group($food, 'Food Menu');

        $this->assertSame(['All dishes', 'Add dish', 'Price & availability'], array_column($menu['children'], 'label'));
        $this->assertSame(
            array_column($this->group($this->seller(SellerStatus::Approved), 'Catalog')['children'], 'route'),
            array_column($menu['children'], 'route'),
        );
        $this->assertNotContains('Catalog', $this->labels($this->menu->for($food, mayTrade: true)));
    }

    public function test_a_pending_store_sees_only_what_it_may_act_on(): void
    {
        $this->registerRoutes(['seller.dashboard', 'seller.status', 'seller.kyc', 'seller.account']);

        $labels = $this->labels($this->menu->for($this->seller(SellerStatus::Pending), mayTrade: false));

        $this->assertSame(['Store Management', 'Account status', 'KYC documents', 'Profile', 'Support'], $labels);
        $this->assertNotContains('Orders', $labels);
    }

    public function test_a_suspended_store_is_treated_like_a_pending_one(): void
    {
        $this->registerRoutes(['seller.status', 'seller.kyc', 'seller.account']);

        $this->assertNotContains(
            'Catalog',
            $this->labels($this->menu->for($this->seller(SellerStatus::Suspended), mayTrade: false)),
        );
    }

    public function test_an_account_with_no_store_still_reaches_its_status_page(): void
    {
        $this->registerRoutes(['seller.status', 'seller.kyc', 'seller.account']);

        $this->assertContains('Account status', $this->labels($this->menu->for(null, mayTrade: false)));
    }

    /**
     * Every seller screen is now registered, so nothing is pruned: the menu an
     * approved store sees is the whole menu, headings and all.
     *
     * This asserts against the app's real route table rather than a fixture,
     * so a route renamed without the sidebar being updated fails here.
     */
    public function test_the_live_route_table_backs_every_menu_item(): void
    {
        $menu = $this->menu->for($this->seller(SellerStatus::Approved), mayTrade: true);

        $this->assertSame(
            ['Store Management', 'Dashboard', 'Orders', 'Catalog', 'My store', 'Reviews', 'Marketing', 'Earnings', 'Wallet', 'Subscription', 'Shop QR Code', 'Staff', 'KYC documents', 'Profile', 'Support'],
            $this->labels($menu),
        );
        $this->assertSame(['Store Management', 'Store: ', 'Selling', 'Shop', 'Account'], $this->headings($menu));
    }

    /**
     * The rule that kept the panel usable mid-build still holds: an item whose
     * route is not registered is dropped rather than rendered as a link that
     * would 404, and a heading left over nothing goes with it.
     *
     * The route table is emptied first so the case survives the panel being
     * finished — the rule outlives the half-built panel that needed it.
     */
    public function test_an_unbuilt_screen_is_dropped_rather_than_shown_as_a_dead_link(): void
    {
        // Everything except seller.kyc, standing in for a screen not yet built.
        $this->onlyRoutes([
            'seller.dashboard', 'seller.order.incoming', 'seller.order.active',
            'seller.order.completed', 'seller.item.index', 'seller.item.create',
            'seller.item.stock', 'seller.store.profile', 'seller.store.timings',
            'seller.store.zone', 'seller.payout.index', 'seller.payout.statements',
            'seller.account',
        ]);

        $menu = $this->menu->for($this->seller(SellerStatus::Approved), mayTrade: true);

        $this->assertNotContains('KYC documents', $this->labels($menu));
        $this->assertContains('Profile', $this->labels($menu));
        $this->assertContains('Account', $this->headings($menu));
    }

    /** A heading with nothing left under it is dropped with its items. */
    public function test_an_empty_heading_is_dropped_with_its_items(): void
    {
        $this->onlyRoutes(['seller.dashboard']);

        $menu = $this->menu->for($this->seller(SellerStatus::Approved), mayTrade: true);

        $this->assertSame(['Dashboard'], $this->labels($menu));
        $this->assertSame(['Store: '], $this->headings($menu));
    }

    /**
     * Half a group is still a group: the parent survives on the children that
     * exist and points at the first of them rather than at its own route.
     *
     * The route table is emptied first, so the case is still testable once
     * every screen in the group has been built — the rule outlives the
     * half-built panel that first needed it.
     */
    public function test_a_group_survives_on_the_children_that_do_exist(): void
    {
        $this->onlyRoutes(['seller.payout.index']);

        $earnings = collect($this->menu->for($this->seller(SellerStatus::Approved), mayTrade: true))
            ->firstWhere('label', 'Earnings');

        $this->assertNotNull($earnings);
        $this->assertSame(['Summary'], array_column($earnings['children'], 'label'));
        $this->assertSame('seller.payout.index', $earnings['route']);
    }

    /**
     * The badge counts orders, so it needs a real store — an unsaved model has
     * no key to scope the count to, and must not produce a number anyway.
     */
    public function test_an_unsaved_store_gets_no_order_badge(): void
    {
        $this->registerRoutes(['seller.dashboard', 'seller.order.incoming']);

        $orders = collect($this->menu->for($this->seller(SellerStatus::Approved), mayTrade: true))
            ->firstWhere('label', 'Orders');

        $this->assertNull($orders['badge']);
    }

    /** KYC is compulsory: an approved store whose papers are not verified gets the restricted menu. */
    public function test_an_approved_store_without_verified_kyc_sees_the_restricted_menu(): void
    {
        $this->registerRoutes(['seller.dashboard', 'seller.order.incoming', 'seller.status', 'seller.kyc']);

        $labels = $this->labels($this->menu->for($this->seller(SellerStatus::Approved), mayTrade: false));

        $this->assertNotContains('Orders', $labels);
        $this->assertContains('Account status', $labels);
    }

    /** @return array<string, mixed> */
    private function group(Seller $seller, string $label): array
    {
        $group = collect($this->menu->for($seller, mayTrade: true))->firstWhere('label', $label);
        $this->assertNotNull($group, "No {$label} group.");

        return $group;
    }

    private function seller(SellerStatus $status): Seller
    {
        $seller = new Seller;
        $seller->status = $status;

        return $seller;
    }

    /**
     * The named routes and nothing else, for a case that needs a screen to be
     * missing. Each test boots its own app, so emptying the table is contained
     * to this one.
     *
     * @param  list<string>  $names
     */
    private function onlyRoutes(array $names): void
    {
        Route::setRoutes(new RouteCollection);

        $this->registerRoutes($names);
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
