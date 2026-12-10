<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\RejectItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\ItemStatus;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\StockBoard;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSellerCategories;
use Tests\TestCase;

/**
 * The seller Catalog screens acting on many rows at once: the stock toggle,
 * the three bulk actions, the import and the stock board.
 *
 * Most of this file asks one question several ways — can a seller reach
 * another store's catalog? Through a ticked checkbox, through a row action,
 * through a column in an import file. It must be no every time, because ids
 * and files both arrive from the browser.
 */
final class SellerCatalogBulkSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesSellerCategories, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-seller-bulk');
    }

    public function test_the_row_action_flips_the_sellers_own_stock_flag(): void
    {
        $item = $this->makePublishedItem();

        $this->assertTrue((bool) $item->is_in_stock);

        $list = Livewire::actingAs($this->owner)->test(ItemList::class);

        $list->call('rowAction', 'stock', $item->id);
        $this->assertFalse((bool) $item->refresh()->is_in_stock);

        $list->call('rowAction', 'stock', $item->id);
        $this->assertTrue((bool) $item->refresh()->is_in_stock);
    }

    /** A seller may flip its own flag but never clear ZooneOne's withdrawal. */
    public function test_stock_toggle_cannot_clear_an_admin_withdrawal(): void
    {
        $item = $this->makePublishedItem();
        $item->forceFill(['is_stock_blocked' => true, 'is_in_stock' => false])->save();

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->call('rowAction', 'stock', $item->id);

        $item->refresh();

        $this->assertTrue((bool) $item->is_in_stock);
        $this->assertTrue((bool) $item->is_stock_blocked);
        $this->assertFalse($item->isSellable());
    }

    /** A rival's id in a row action is refused, not acted on. */
    public function test_the_row_action_refuses_another_stores_item(): void
    {
        $theirs = $this->makeRivalItem($this->makeRivalStore('smoke-seller-bulk'));

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->call('rowAction', 'stock', $theirs->id);

        $this->assertTrue((bool) $theirs->refresh()->is_in_stock);
    }

    /**
     * The bulk IDOR check, and the reason ownedIds() exists. The ids arrive
     * from the browser, so a hand-edited checkbox is the attack — the rival's
     * price must not move while the seller's own does.
     */
    public function test_a_bulk_reprice_cannot_reach_another_stores_item(): void
    {
        $mine = $this->makePublishedItem('Mine', '100');
        $theirs = $this->makeRivalItem($this->makeRivalStore('smoke-seller-bulk'));

        $theirsBefore = (int) $theirs->price_paise;

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('selected', [(string) $mine->id, (string) $theirs->id])
            ->call('bulkAction', 'price')
            ->set('pricePercent', '10')
            ->call('applyBulkPrice')
            ->assertHasNoErrors();

        $this->assertSame(11000, (int) $mine->refresh()->price_paise);
        $this->assertSame($theirsBefore, (int) $theirs->refresh()->price_paise);
    }

    /** A percentage outside the sane band is reported on the field, not thrown. */
    public function test_a_nonsense_reprice_percentage_is_refused(): void
    {
        $mine = $this->makePublishedItem('Mine', '100');

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('selected', [(string) $mine->id])
            ->call('bulkAction', 'price')
            ->set('pricePercent', '0')
            ->call('applyBulkPrice')
            ->assertHasErrors(['pricePercent' => 'not_in']);

        $this->assertSame(10000, (int) $mine->refresh()->price_paise);
    }

    public function test_a_bulk_stock_change_cannot_reach_another_stores_item(): void
    {
        $mine = $this->makePublishedItem('Mine');
        $theirs = $this->makeRivalItem($this->makeRivalStore('smoke-seller-bulk'));

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('selected', [(string) $mine->id, (string) $theirs->id])
            ->call('bulkAction', 'out-of-stock');

        $this->assertFalse((bool) $mine->refresh()->is_in_stock);
        $this->assertTrue((bool) $theirs->refresh()->is_in_stock);
    }

    /** A mixed selection publishes the drafts and leaves the rest alone. */
    public function test_a_bulk_publish_publishes_the_drafts_and_skips_the_rest(): void
    {
        $draft = $this->makeDraftItem('Draft one');
        $published = $this->makePublishedItem('Already live');

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('selected', [(string) $draft->id, (string) $published->id])
            ->call('bulkAction', 'publish');

        $this->assertSame(ItemStatus::Published, $draft->refresh()->status);
        $this->assertSame(ItemStatus::Published, $published->refresh()->status);
    }

    /** A bulk publish never revives a row ZooneOne took down, nor a rival's draft. */
    public function test_a_bulk_publish_skips_takedowns_and_rival_rows(): void
    {
        $down = app(RejectItemAction::class)->handle(
            $this->makePublishedItem('Taken down'),
            'Wrong photo',
            $this->marketplaceAdmin,
        );
        $theirs = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->makeRivalStore('smoke-seller-bulk')->id,
            'category_id' => $this->category->id,
            'name' => 'Their draft',
            'unit_label' => '1 kg',
            'price_rupees' => '150',
        ]));

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('selected', [(string) $down->id, (string) $theirs->id])
            ->call('bulkAction', 'publish');

        $this->assertSame(ItemStatus::Rejected, $down->refresh()->status);
        $this->assertSame(ItemStatus::Draft, $theirs->refresh()->status);
    }

    /**
     * The import has no seller_slug column at all, so there is no field in
     * which to name another store — rows land in the signed-in one.
     */
    public function test_the_import_writes_into_the_signed_in_store(): void
    {
        $this->assertNotContains('seller_slug', ItemList::IMPORT_COLUMNS);

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('importFile', $this->sellerImportFile([
                [$this->ownCategory($this->category)->name, 'Imported dosa', '', 'SKU-1', '1 plate', '60', '1'],
            ]))
            ->call('import')
            ->assertHasNoErrors();

        $item = Item::query()->where('name', 'Imported dosa')->firstOrFail();

        $this->assertSame((int) $this->store->id, (int) $item->seller_id);
        $this->assertSame(ItemStatus::Published, $item->status);
        $this->assertSame(6000, (int) $item->price_paise);
    }

    /** A re-import of the same slug updates that row rather than failing. */
    public function test_a_re_import_updates_the_existing_row(): void
    {
        $existing = $this->makePublishedItem('Family pack', '200');

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('importFile', $this->sellerImportFile([
                [$this->ownCategory($this->category)->name, 'Family pack', $existing->slug, '', '1 kg', '225', '1'],
            ]))
            ->call('import')
            ->assertHasNoErrors();

        $existing->refresh();

        $this->assertSame(22500, (int) $existing->price_paise);
        $this->assertSame(ItemStatus::Published, $existing->status);
        $this->assertSame(1, Item::query()->where('slug', $existing->slug)->count());
    }

    /** A category outside the store's vertical is refused, and nothing is written. */
    public function test_the_import_refuses_a_category_outside_the_stores_vertical(): void
    {
        $other = $this->makeForeignCategory();

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('importFile', $this->sellerImportFile([
                [$other->slug, 'Cough syrup', '', '', '100 ml', '90', '1'],
            ]))
            ->call('import');

        $this->assertSame(0, Item::query()->where('name', 'Cough syrup')->count());
    }

    /** A bad row rolls the whole file back, so no half-import is left behind. */
    public function test_one_bad_row_imports_nothing(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->set('importFile', $this->sellerImportFile([
                [$this->ownCategory($this->category)->name, 'Good row', '', '', '1 kg', '100', '1'],
                [$this->ownCategory($this->category)->name, '', '', '', '1 kg', 'not-a-price', '1'],
            ]))
            ->call('import');

        $this->assertSame(0, Item::query()->where('name', 'Good row')->count());
    }

    public function test_the_list_exports(): void
    {
        $this->makePublishedItem();

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->call('export', 'xlsx')
            ->assertFileDownloaded();
    }

    /** The board opens on what can actually sell, so a draft is not in its way. */
    public function test_the_stock_board_opens_on_published_items(): void
    {
        $published = $this->makePublishedItem('On the shelf');
        $draft = $this->makeDraftItem('Still writing');

        Livewire::actingAs($this->owner)
            ->test(StockBoard::class)
            ->assertSet('filters', ['status' => ItemStatus::Published->value])
            ->assertSee($published->name)
            ->assertDontSee($draft->name);
    }

    /**
     * The board carries a view column, which an export cannot render — it is
     * marked notExportable for that reason, so this proves the export still
     * runs rather than tripping over it.
     */
    public function test_the_stock_board_exports(): void
    {
        $this->makePublishedItem('On the shelf');

        Livewire::actingAs($this->owner)
            ->test(StockBoard::class)
            ->call('export', 'csv')
            ->assertFileDownloaded();
    }

    /** The board flips stock too, and reports why a row still will not sell. */
    public function test_the_stock_board_flips_stock(): void
    {
        $item = $this->makePublishedItem('On the shelf');

        Livewire::actingAs($this->owner)
            ->test(StockBoard::class)
            ->call('rowAction', 'stock', $item->id);

        $this->assertFalse((bool) $item->refresh()->is_in_stock);
    }
}
