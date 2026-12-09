<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\DeliveryType;
use App\Enums\ItemKind;
use App\Enums\SuperCategoryType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Models\Seller;
use App\Models\SuperCategory;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The destructive data migration that folds every old vertical into the three
 * typed rows. The test database already ran it on an empty table, so this
 * test removes the typed rows, rebuilds an old-style taxonomy — including a
 * display_mode=service vertical whose slug collides with the new Services
 * row, and two category slugs that collide once merged — then runs up().
 *
 *   php artisan test --filter=TaxonomyCollapseMigrationSmokeTest
 */
final class TaxonomyCollapseMigrationSmokeTest extends TestCase
{
    use RefreshDatabase;

    private CommissionSlab $slab;

    /** @var array<string, SuperCategory> */
    private array $old = [];

    /** @var array<string, Category> */
    private array $categories = [];

    protected function setUp(): void
    {
        parent::setUp();

        SuperCategory::query()->whereNotNull('type')->delete();

        $this->slab = CommissionSlab::query()->create([
            'name' => 'Legacy default', 'rate_bps' => 1000,
            'effective_from' => IstDate::today(), 'is_active' => true,
        ]);

        $this->old['food'] = $this->oldVertical('Food', 'food', 'seller-first');
        $this->old['stationery'] = $this->oldVertical('Stationery', 'stationery', 'item-first');
        $this->old['services'] = $this->oldVertical('Home Services', 'services', 'service');

        $this->categories['food'] = $this->category($this->old['food'], 'Essentials', 'essentials');
        $this->categories['stationery'] = $this->category($this->old['stationery'], 'Essentials', 'essentials');
        $this->categories['cleaning'] = $this->category($this->old['services'], 'Home Cleaning', 'home-cleaning');
    }

    public function test_old_verticals_fold_into_the_three_typed_rows(): void
    {
        $this->runMigration();

        $rows = SuperCategory::query()->orderBy('sort_order')->get();

        $this->assertSame(['product', 'service', 'both'], $rows->map(fn ($r) => $r->type?->value)->all());
        $this->assertSame(['product', 'services', 'both'], $rows->pluck('slug')->all());
        $this->assertSame(0, SuperCategory::query()->whereNull('type')->count(), 'Old rows must be deleted');
        $this->assertSame($this->slab->id, (int) SuperCategory::forType(SuperCategoryType::Product)->default_commission_slab_id);
    }

    public function test_categories_sellers_and_slabs_are_re_pointed(): void
    {
        $foodStore = $this->seller($this->old['food'], 'food-store');
        $serviceStore = $this->seller($this->old['services'], 'clean-co');
        $stationerySlab = CommissionSlab::query()->create([
            'name' => 'Stationery rate', 'super_category_id' => $this->old['stationery']->id,
            'rate_bps' => 500, 'effective_from' => IstDate::today(), 'is_active' => true,
        ]);

        $this->runMigration();

        $product = SuperCategory::forType(SuperCategoryType::Product);
        $service = SuperCategory::forType(SuperCategoryType::Service);

        $this->assertSame($product->id, (int) $this->categories['food']->refresh()->super_category_id);
        $this->assertSame($product->id, (int) $this->categories['stationery']->refresh()->super_category_id);
        $this->assertSame($service->id, (int) $this->categories['cleaning']->refresh()->super_category_id);
        $this->assertSame($product->id, (int) $foodStore->refresh()->super_category_id);
        $this->assertSame($service->id, (int) $serviceStore->refresh()->super_category_id);
        $this->assertSame($product->id, (int) $stationerySlab->refresh()->super_category_id);
    }

    public function test_colliding_category_slugs_are_deduped_inside_the_target(): void
    {
        $this->runMigration();

        $this->assertSame('essentials', $this->categories['food']->refresh()->slug);
        $this->assertSame('essentials-2', $this->categories['stationery']->refresh()->slug);
        $this->assertSame('home-cleaning', $this->categories['cleaning']->refresh()->slug);
    }

    public function test_service_vertical_items_and_packages_become_kind_service(): void
    {
        $foodStore = $this->seller($this->old['food'], 'food-store');
        $serviceStore = $this->seller($this->old['services'], 'clean-co');

        $product = $this->item($foodStore, $this->categories['food'], 'Rice bag');
        $service = $this->item($serviceStore, $this->categories['cleaning'], 'Deep clean');
        $package = $this->item($serviceStore, $this->categories['cleaning'], 'Basic', $service);

        $this->runMigration();

        $this->assertSame(ItemKind::Product, $product->refresh()->kind);
        $this->assertSame(ItemKind::Service, $service->refresh()->kind);
        $this->assertSame(ItemKind::Service, $package->refresh()->kind);
    }

    private function runMigration(): void
    {
        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_12_10_000002_collapse_super_categories_into_three_types.php');
        $migration->up();
    }

    private function oldVertical(string $name, string $slug, string $mode): SuperCategory
    {
        return SuperCategory::query()->create([
            'name' => $name, 'slug' => $slug, 'icon' => 'home', 'sort_order' => 1, 'is_active' => true,
            'display_mode' => $mode, 'delivery_type' => DeliveryType::Both->value,
            'handler_key' => 'generic', 'default_commission_slab_id' => $this->slab->id,
        ]);
    }

    private function category(SuperCategory $vertical, string $name, string $slug): Category
    {
        return Category::query()->create([
            'super_category_id' => $vertical->id, 'name' => $name, 'slug' => $slug,
            'sort_order' => 1, 'is_active' => true,
        ]);
    }

    private function seller(SuperCategory $vertical, string $slug): Seller
    {
        $owner = User::query()->create([
            'name' => 'Legacy '.$slug, 'email' => $slug.'@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);

        return Seller::query()->create([
            'user_id' => $owner->id, 'super_category_id' => $vertical->id,
            'store_name' => 'Legacy '.$slug, 'slug' => $slug, 'phone' => '9900110022',
            'address_line' => '1 Test Road', 'city' => 'Pune', 'state' => 'Maharashtra',
            'pincode' => '411001', 'lat' => '18.5204303', 'lng' => '73.8567437',
            'zone_radius_km' => '5.00', 'delivery_type' => DeliveryType::Seller->value,
        ]);
    }

    /** A pre-migration row: kind is left at the column default, product. */
    private function item(Seller $seller, Category $category, string $name, ?Item $parent = null): Item
    {
        $item = new Item;
        $item->forceFill([
            'seller_id' => $seller->id, 'category_id' => $category->id, 'parent_item_id' => $parent?->id,
            'name' => $name, 'slug' => str($name)->slug()->value(), 'unit_label' => 'unit', 'price_paise' => 10000,
        ])->save();

        return $item->refresh();
    }
}
