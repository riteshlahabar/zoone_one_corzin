<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\DeliveryType;
use App\Enums\SuperCategoryType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Models\Seller;
use App\Models\SuperCategory;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Modules\Admin\Catalog\Livewire\ItemList;

/**
 * The fixture the admin menu 5 smoke tests need: an admin, the Product super-category, one
 * category and a store to list items under. Items are built through the real
 * UpsertItemAction, so the fixture cannot drift from the domain.
 *
 * Kept apart from the assertions so neither file has two reasons to change.
 */
trait BuildsACatalog
{
    private User $admin;

    private Seller $seller;

    private Category $category;

    private function buildCatalogFixture(string $emailPrefix): void
    {
        $this->admin = User::query()->create([
            'name' => 'Catalog Admin',
            'email' => $emailPrefix.'-admin@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $slab = CommissionSlab::query()->create([
            'name' => 'Catalog default',
            'rate_bps' => 1000,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        $vertical = SuperCategory::forType(SuperCategoryType::Product);
        $vertical->forceFill([
            'is_active' => true,
            'delivery_type' => DeliveryType::Both->value,
            'handler_key' => 'generic',
            'default_commission_slab_id' => $slab->id,
        ])->save();

        $marketplace = Category::query()->create([
            'super_category_id' => $vertical->id,
            'name' => 'Food',
            'slug' => 'food',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->category = Category::query()->create([
            'super_category_id' => $vertical->id,
            'parent_id' => $marketplace->id,
            'name' => 'Biryani',
            'slug' => 'biryani',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $owner = User::query()->create([
            'name' => 'Catalog Seller',
            'email' => $emailPrefix.'-seller@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $this->seller = Seller::query()->create([
            'user_id' => $owner->id,
            'super_category_id' => $vertical->id,
            'category_id' => $marketplace->id,
            'store_name' => 'Screens Kitchen',
            'slug' => 'screens-kitchen',
            'phone' => '9900110044',
            'address_line' => '3 Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'lat' => '18.5204303',
            'lng' => '73.8567437',
            'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function makeItem(array $overrides = []): Item
    {
        return app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->seller->id,
            'category_id' => $this->category->id,
            'name' => 'Biryani Family Pack',
            'unit_label' => '1 kg',
            'price_rupees' => '249.00',
            ...$overrides,
        ]));
    }

    /** @param  list<list<string>>  $rows */
    private function importFile(array $rows): File
    {
        $csv = implode(',', ItemList::IMPORT_COLUMNS)."\n";

        foreach ($rows as $row) {
            $csv .= implode(',', $row)."\n";
        }

        return UploadedFile::fake()->createWithContent('catalog.csv', $csv);
    }
}
