<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\ItemVariantRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemList;
use ReflectionMethod;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/** Variants in the catalog's CSV / Excel import and export. */
final class ItemVariantFileSmokeTest extends TestCase
{
    use BuildsASellerCatalog;
    use MakesSubcategories;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-variant-file');
    }

    public function test_an_import_row_with_variant_of_adds_a_variant(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('importFile', $this->sellerImportFile([
                [$this->ownCategory($this->category)->name, 'Basmati rice', 'BR-1', '1 kg', '120', '1', '30', ''],
                ['', '', 'BR-5', '5 kg', '560', '1', '8', 'Basmati rice'],
            ]))
            ->call('import')
            ->assertHasNoErrors();

        $product = Item::query()->where('slug', 'basmati-rice')->firstOrFail();
        $variant = $product->variants()->firstOrFail();

        $this->assertSame('5 kg', $variant->unit_label);
        $this->assertSame(56000, $variant->price_paise);
        $this->assertSame(8, $variant->stock_qty);
        $this->assertSame('Basmati rice', $variant->name);
        // A new product waits for ZooneOne's approval (82e747a0), its variations with it.
        $this->assertSame(ItemStatus::PendingReview, $product->status);
        $this->assertFalse($variant->status->canSell(), 'Not for sale before approval.');

        $this->approveProduct($product);
        $this->assertTrue($variant->refresh()->status->canSell());
    }

    public function test_a_re_import_updates_the_variant_by_its_unit(): void
    {
        $product = $this->productWithVariant();

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('importFile', $this->sellerImportFile([
                ['', '', '', '2 KG', '95', '1', '', $product->name],
            ]))
            ->call('import')
            ->assertHasNoErrors();

        $this->assertSame(1, $product->variants()->count());
        $variant = $product->variants()->firstOrFail();
        $this->assertSame(9500, $variant->price_paise);
        $this->assertSame(4, $variant->stock_qty, 'A blank stock_qty keeps the count.');
    }

    /** IDOR: variant_of resolves inside this store only. */
    public function test_variant_of_cannot_name_another_stores_product(): void
    {
        $theirs = $this->makeRivalItem($this->makeRivalStore('variant-file'));

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('importFile', $this->sellerImportFile([
                ['', '', '', '2 kg', '10', '1', '5', $theirs->name],
            ]))
            ->call('import');

        $this->assertSame(0, Item::query()->where('parent_item_id', $theirs->id)->count());
    }

    public function test_the_export_lists_each_product_then_its_variants(): void
    {
        $product = $this->productWithVariant();
        $other = $this->makePublishedItem('Another item');

        $rows = app(ItemVariantRepositoryContract::class)
            ->withVariantsForExport(
                (int) $this->store->id,
                app(ItemRepositoryContract::class)->queryForSeller((int) $this->store->id),
            )
            ->get();

        $ids = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();
        $variant = $product->variants()->firstOrFail();

        $this->assertContains((int) $other->id, $ids);
        $this->assertSame(array_search((int) $product->id, $ids, true) + 1, array_search((int) $variant->id, $ids, true));
        $this->assertSame('Tomatoes', $rows->firstWhere('id', $variant->id)->parent->name);

        // catalogConfig() is protected; reflection reads the real config.
        $table = Livewire::actingAs($this->owner)->test(ItemList::class)->instance();
        $built = (new ReflectionMethod(ItemList::class, 'catalogConfig'))->invoke($table);
        $labels = fn (array $columns) => array_map(fn ($c) => $c->label, $columns);

        $this->assertContains('Variant of', $labels($built->exportColumns()));
        $this->assertNotContains('Variant of', $labels($built->visibleColumns()));
        $this->assertNotContains('Slug', $labels($built->exportColumns()));

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->call('export', 'csv')
            ->assertFileDownloaded();
    }

    private function productWithVariant(): Item
    {
        $product = $this->makePublishedItem('Tomatoes', '45');

        app(SaveItemVariantAction::class)->handle($product, VariantData::fromArray([
            'label' => '2 kg', 'price_rupees' => '85', 'stock_qty' => 4,
        ]));

        return $product;
    }
}
