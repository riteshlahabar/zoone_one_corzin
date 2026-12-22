<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * The catalog import writes products only: a Services store is refused, and
 * a Both store's file can neither overwrite a service nor hang a variant off
 * one.
 *
 *   php artisan test --filter=SellerItemKindImportSmokeTest
 */
final class SellerItemKindImportSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;
    use MakesSubcategories;

    private Category $category;

    private function storeOfType(BusinessType $type): void
    {
        // A refused row's error file goes to the private disk.
        Storage::fake('local');
        $this->buildApprovedStore('import-'.$type->value, $type);

        $this->category = Category::query()->create([
            'business_type' => $this->vertical->value, 'parent_id' => $this->marketplaceCategory->id,
            'name' => 'Shelf', 'slug' => 'shelf', 'sort_order' => 1, 'is_active' => true,
        ]);
    }

    public function test_a_both_store_imports_rows_as_products(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        $this->storeOfType(BusinessType::Product);

        $this->import([['shelf', 'Imported Jar', '', '', '1 piece', '99', '1', '5', '']]);

        $this->assertSame(ItemKind::Product, Item::query()->where('name', 'Imported Jar')->sole()->kind);
    }

    public function test_a_services_store_cannot_import_products(): void
    {
        $this->storeOfType(BusinessType::Service);

        $this->import([['shelf', 'Imported Jar', '', '', '1 piece', '99', '1', '5', '']]);

        $this->assertSame(0, Item::query()->count());
    }

    public function test_a_service_is_neither_overwritten_nor_given_variants(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        $this->storeOfType(BusinessType::Product);
        $service = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id, 'category_id' => $this->category->id,
            'kind' => ItemKind::Service, 'name' => 'Repair', 'unit_label' => 'service', 'price_rupees' => '300',
        ]));

        $this->import([['shelf', 'Repair', $service->slug, '', '1 piece', '1', '1', '5', '']]);
        $this->import([['', '', '', '', 'Large', '500', '1', '5', $service->slug]]);

        $service->refresh();
        $this->assertSame(ItemKind::Service, $service->kind);
        $this->assertSame(30000, (int) $service->price_paise);
        $this->assertSame(1, Item::query()->count());
    }

    /** @param  list<list<string>>  $rows */
    private function import(array $rows): void
    {
        $csv = implode(',', ItemList::IMPORT_COLUMNS)."\n";

        foreach ($rows as $row) {
            $csv .= implode(',', $row)."\n";
        }

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('my-catalog.csv', $csv))
            ->call('import');
    }
}
