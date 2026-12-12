<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Enums\UserRole;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerListings;
use Modules\Seller\Catalog\Livewire\ItemList as SellerItemList;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * A package tier is a child `items` row, so every unguarded item query counts
 * it as a product. The fixture's store sells one service with two packages:
 * every list and count below must say one item, not three.
 *
 *   php artisan test --filter=ServicePackageListingSmokeTest
 */
final class ServicePackageListingSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('package-listing');
    }

    public function test_the_fixture_really_holds_three_item_rows(): void
    {
        // Without this the assertions below could pass on an empty table.
        $this->assertSame(3, Item::query()->count());
        $this->assertSame($this->service->id, (int) $this->basic->parent_item_id);
    }

    public function test_the_admin_item_list_query_skips_packages(): void
    {
        $ids = app(ItemRepositoryContract::class)->query()->pluck('id')->all();

        $this->assertSame([$this->service->id], array_map('intval', $ids));
    }

    public function test_the_seller_catalog_query_skips_packages(): void
    {
        $ids = app(ItemRepositoryContract::class)
            ->queryForSeller($this->store->id)
            ->pluck('id')
            ->all();

        $this->assertSame([$this->service->id], array_map('intval', $ids));
    }

    public function test_every_item_count_skips_packages(): void
    {
        $items = app(ItemRepositoryContract::class);

        $this->assertSame(1, $items->countForSeller($this->store->id));
        $this->assertSame(1, $items->sellableCountForSeller($this->store->id));
        $this->assertSame(1, $items->countWithStatus($this->service->status));
        $this->assertSame(1, $items->countsByStatus()[$this->service->status->value]);
    }

    public function test_neither_panel_list_renders_a_package_row(): void
    {
        $admin = User::query()->create([
            'name' => 'Package Admin',
            'email' => 'package-listing-viewer@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(SellerListings::class, ['id' => $this->store->id])
            ->assertSee('Deep Home Cleaning')
            ->assertDontSee('Premium');

        Livewire::actingAs($this->owner)
            ->test(SellerItemList::class)
            ->assertSee('Deep Home Cleaning')
            ->assertDontSee('Premium');
    }
}
