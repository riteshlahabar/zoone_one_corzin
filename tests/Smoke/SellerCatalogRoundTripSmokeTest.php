<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Models\Item;
use App\Models\ItemChangeRequest;
use App\Support\FieldLabel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\ApprovesProducts;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/** The My catalog export goes back in through its own import. */
final class SellerCatalogRoundTripSmokeTest extends TestCase
{
    use ApprovesProducts, BuildsASellerStore, MakesSubcategories, ReadsAnExport, RefreshDatabase;

    private const PRODUCTS = "Fruits,Alphonso Mango,M-1,1 kg,1349.50,yes,1400,,1280.05,0804,5,\n"
        .",,M-2,2 kg,2679,no,0,Alphonso Mango,,,,\n"
        ."Fruits,'@home Basket,,1 kg,99,yes,,,,,,\n";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_a_product_stores_export_imports_back_unchanged(): void
    {
        $this->fill(BusinessType::Product, self::PRODUCTS);
        $before = $this->rows();
        $this->assertCount(3, $before);
        $this->assertContains('@home Basket', array_column($before, 'name'));

        $csv = $this->export();
        $this->assertStringContainsString('1349.50', $csv);
        $this->assertStringNotContainsString('₹1,349', $csv);
        $header = str_getcsv(substr((string) strtok($csv, "\n"), 3));
        $wanted = array_values(FieldLabel::map(ItemList::IMPORT_COLUMNS));
        $this->assertSame($wanted, array_slice($header, 0, count($wanted)));
        $this->assertSame($header, array_unique($header));

        $this->assertImported($this->import($csv));
        $this->assertSame($before, $this->rows());
    }

    public function test_an_approved_product_sends_nothing_for_approval_and_takes_an_edited_price(): void
    {
        $this->fill(BusinessType::Product, self::PRODUCTS);
        Item::query()->whereNull('parent_item_id')->get()->each(fn (Item $item) => $this->approveProduct($item));
        $before = $this->rows();

        $csv = $this->export();
        $this->assertImported($this->import($csv));
        $this->assertSame($before, $this->rows());
        $this->assertSame(0, ItemChangeRequest::query()->where('status', 'pending')->count());

        $this->assertImported($this->import(str_replace(['1349.50', '2679.00'], ['1300', '2600.25'], $csv)));
        $this->assertSame([130000, 260025, 9900], Item::query()->orderBy('id')->get()->pluck('price_paise')->map(fn ($p): int => (int) $p)->all());
        $this->assertCount(3, $this->rows());
    }

    public function test_a_food_stores_export_imports_back_unchanged(): void
    {
        $this->fill(BusinessType::Food, "Fruits,Paneer Tikka,,1 plate,320,yes,,,,,5,veg\n,,,Half plate,180,yes,,Paneer Tikka,,,,\n");
        $before = $this->rows();
        $this->assertCount(2, $before);

        $csv = $this->export();
        $this->assertStringNotContainsString('SKU', $csv);
        $this->assertImported($this->import($csv));
        $this->assertSame($before, $this->rows());
    }

    private function fill(BusinessType $type, string $rows): void
    {
        $this->buildApprovedStore('round-trip', $type);
        $this->ownCategory($this->marketplaceCategory, name: 'Fruits');
        $this->assertImported($this->import(implode(',', ItemList::IMPORT_COLUMNS)."\n".$rows));
    }

    private function export(): string
    {
        return $this->csvFrom(Livewire::actingAs($this->owner)->test(ItemList::class)->call('export', 'csv'));
    }

    private function import(string $csv): Testable
    {
        return Livewire::actingAs($this->owner)->test(ItemList::class)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent('my-catalog.csv', $csv))->call('import');
    }

    private function assertImported(Testable $screen): void
    {
        $this->assertNull($screen->get('importFailure'));
        $this->assertSame([], $screen->get('importErrors'));
        $this->assertFalse($screen->get('showImport'));
    }

    /** @return list<array<string, mixed>> Every stored column but the times. */
    private function rows(): array
    {
        return Item::query()->orderBy('id')->get()
            ->map(fn (Item $item): array => array_diff_key($item->getRawOriginal(), array_flip(['created_at', 'updated_at'])))->all();
    }
}
