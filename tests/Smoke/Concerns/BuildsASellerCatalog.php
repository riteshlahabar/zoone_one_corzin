<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Models\Category;
use App\Models\Item;
use App\Models\SuperCategory;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Modules\Seller\Catalog\Livewire\ItemList;

/**
 * What the seller Catalog smoke tests need on top of BuildsAnOrder: a draft of
 * this store's own, a category belonging to someone else's vertical, and an
 * import file in the seller panel's own column order.
 *
 * Kept apart from the assertions so neither file has two reasons to change,
 * and shared by both catalog test files so the fixture is written once.
 */
trait BuildsASellerCatalog
{
    use BuildsAnOrder;

    /** A draft in this store, through the real Action so the fixture cannot drift. */
    private function makeDraftItem(string $name = 'Draft pack'): Item
    {
        return app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id,
            'category_id' => $this->category->id,
            'name' => $name,
            'unit_label' => '1 kg',
            'price_rupees' => '120',
        ]));
    }

    /**
     * A category under a different vertical, which this store may not list
     * under however it is named — by a form field or by an import column.
     */
    private function makeForeignCategory(): Category
    {
        $vertical = SuperCategory::query()->create([
            'name' => 'Medicine',
            'slug' => 'medicine',
            'icon' => 'activity',
            'sort_order' => 2,
            'is_active' => true,
            'display_mode' => DisplayMode::SellerFirst->value,
            'delivery_type' => DeliveryType::Both->value,
            'handler_key' => 'generic',
            'default_commission_slab_id' => $this->slab->id,
        ]);

        return Category::query()->create([
            'super_category_id' => $vertical->id,
            'name' => 'Syrups',
            'slug' => 'syrups',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    /**
     * An import file in the seller panel's header order — which has no
     * seller_slug column, because the store comes from the session.
     *
     * @param  list<list<string>>  $rows
     */
    private function sellerImportFile(array $rows): File
    {
        $csv = implode(',', ItemList::IMPORT_COLUMNS)."\n";

        foreach ($rows as $row) {
            $csv .= implode(',', $row)."\n";
        }

        return UploadedFile::fake()->createWithContent('my-catalog.csv', $csv);
    }
}
