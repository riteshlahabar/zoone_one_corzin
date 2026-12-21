<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Seller\Shell\SellerMenu;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\ReadsTheSidebar;
use Tests\TestCase;

/**
 * The seller sidebar per store type: products sit under Catalog, services
 * under Services, and everything a booking needs under Bookings.
 *
 *   php artisan test --filter=SellerServicesMenuSmokeTest
 */
final class SellerServicesMenuSmokeTest extends TestCase
{
    use BuildsASellerStore, ReadsTheSidebar, RefreshDatabase;

    public function test_a_product_store_keeps_its_catalog_and_gets_no_services_group(): void
    {
        $this->buildApprovedStore('menu-product', BusinessType::Product);

        $menu = $this->menu();

        $this->assertSame(['All items', 'Add item', 'Stock & price'], $this->childLabels($menu, 'Catalog'));
        $this->assertArrayNotHasKey('Services', $menu);
        $this->assertArrayNotHasKey('Bookings', $menu);
    }

    public function test_a_services_store_gets_the_services_group_and_no_product_catalog(): void
    {
        $this->buildApprovedStore('menu-service', BusinessType::Service);

        $menu = $this->menu();

        $this->assertArrayNotHasKey('Catalog', $menu);
        $this->assertArrayNotHasKey('Orders', $menu);
        $this->assertSame(['All services', 'Add service'], $this->childLabels($menu, 'Services'));
        $this->assertSame(['Bookings', 'Time slots', 'Enquiries', 'Booking rules'], $this->childLabels($menu, 'Bookings'));
    }

    public function test_a_both_store_splits_products_and_services(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        $this->buildApprovedStore('menu-both', BusinessType::Product);

        $menu = $this->menu();

        $this->assertSame(['All products', 'Add item', 'Stock & price'], $this->childLabels($menu, 'Catalog'));
        $this->assertContains('All services', $this->childLabels($menu, 'Services'));
        $this->assertContains('Add service', $this->childLabels($menu, 'Services'));
    }

    public function test_service_screens_highlight_the_services_group_only(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        $this->buildApprovedStore('menu-active', BusinessType::Product);
        $this->actingAs($this->owner);

        $list = $this->get(route('seller.service.index'))->assertOk()->assertSee('My services')->getContent();
        $this->assertTrue($this->sidebarMarksActive($list, 'Services'));
        $this->assertTrue($this->sidebarMarksActive($list, 'All services'));
        $this->assertFalse($this->sidebarMarksActive($list, 'Catalog'));

        $add = $this->get(route('seller.service.create'))->assertOk()->getContent();
        $this->assertTrue($this->sidebarMarksActive($add, 'Add service'));
        $this->assertFalse($this->sidebarMarksActive($add, 'All services'));

        $products = $this->get(route('seller.item.index'))->assertOk()->assertSee('All products')->getContent();
        $this->assertTrue($this->sidebarMarksActive($products, 'Catalog'));
        $this->assertFalse($this->sidebarMarksActive($products, 'Services'));
    }

    public function test_the_service_edit_screen_keeps_all_services_open(): void
    {
        $this->buildApprovedStore('menu-edit', BusinessType::Service);
        $category = Category::query()->create([
            'parent_id' => $this->marketplaceCategory->id, 'name' => 'Cleaning', 'slug' => 'cleaning', 'sort_order' => 1, 'is_active' => true,
        ]);
        $service = Item::query()->create([
            'seller_id' => $this->store->id, 'category_id' => $category->id, 'kind' => 'service',
            'name' => 'Sofa Cleaning', 'slug' => 'sofa-cleaning', 'unit_label' => 'service', 'price_paise' => 49900,
        ]);

        $html = $this->actingAs($this->owner)
            ->get(route('seller.service.edit', ['id' => $service->id]))->assertOk()->getContent();

        $this->assertTrue($this->sidebarMarksActive($html, 'Services'));
        $this->assertTrue($this->sidebarMarksActive($html, 'All services'));
    }

    public function test_the_moved_routes_still_resolve_under_their_old_names(): void
    {
        $this->buildApprovedStore('menu-routes', BusinessType::Service);
        $this->actingAs($this->owner);

        foreach (['seller.service.index', 'seller.service.create', 'seller.booking.index',
            'seller.booking.slots', 'seller.booking.rules', 'seller.enquiry.index'] as $name) {
            $this->get(route($name))->assertOk();
        }
    }

    public function test_a_product_store_is_sent_from_the_services_list_to_its_catalog(): void
    {
        $this->buildApprovedStore('menu-redirect', BusinessType::Product);

        $this->actingAs($this->owner)->get(route('seller.service.index'))
            ->assertRedirect(route('seller.item.index'));
    }

    /** @return array<string, array<string, mixed>> groups keyed by label */
    private function menu(): array
    {
        return collect(app(SellerMenu::class)->for($this->store->fresh(), mayTrade: true))
            ->filter(fn (array $item) => isset($item['label']))
            ->keyBy('label')->all();
    }

    /**
     * @param  array<string, array<string, mixed>>  $menu
     * @return list<string>
     */
    private function childLabels(array $menu, string $group): array
    {
        $this->assertArrayHasKey($group, $menu);

        return array_column($menu[$group]['children'], 'label');
    }
}
