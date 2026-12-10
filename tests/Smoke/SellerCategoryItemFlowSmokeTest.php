<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\SellerCategoryData;
use App\Actions\Catalog\SellerCategory\SaveSellerCategoryAction;
use App\Enums\ItemKind;
use App\Models\Category;
use App\Models\Item;
use App\Models\SellerCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ProductCategoryList;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSellerCategories;
use Tests\TestCase;

/**
 * What a store category does to items: category_id follows its link, a store
 * with none is told to create one, imports name it, the backfill gives every
 * existing store categories, and the store profile groups by them.
 *
 *   php artisan test --testsuite=Smoke --filter=SellerCategoryItemFlowSmokeTest
 */
final class SellerCategoryItemFlowSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesSellerCategories, RefreshDatabase;

    private Category $drinks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('cat-flow');
        $this->drinks = $this->vertical->categories()->create([
            'name' => 'Drinks', 'slug' => 'drinks', 'sort_order' => 2, 'is_active' => true,
        ]);
        $this->actingAs($this->owner);
    }

    public function test_the_items_admin_category_comes_from_the_chosen_store_category(): void
    {
        $shelf = $this->ownCategory($this->drinks, ItemKind::Product, null, 'Cold drinks');

        Livewire::test(ItemForm::class)
            ->set('form.seller_category_id', (string) $shelf->id)
            ->set('form.name', 'Lassi')->set('form.unit_label', '1 glass')
            ->set('form.price_rupees', '40')->set('form.stock_qty', '5')
            ->call('submit')->assertHasNoErrors();

        $item = Item::query()->where('name', 'Lassi')->sole();
        $this->assertSame([(int) $shelf->id, (int) $this->drinks->id], [(int) $item->seller_category_id, (int) $item->category_id]);

        // Relinking the store category moves its items' admin category too.
        $this->store->categories()->syncWithoutDetaching([$this->category->id]);
        app(SaveSellerCategoryAction::class)->handle($this->store, ItemKind::Product, SellerCategoryData::fromArray([
            'name' => 'Cold drinks', 'category_id' => $this->category->id,
        ]), $shelf);
        $this->assertSame((int) $this->category->id, (int) $item->refresh()->category_id);
    }

    public function test_a_store_without_categories_is_told_to_create_one(): void
    {
        Livewire::test(ItemForm::class)
            ->assertSee('Create a product category first')
            ->assertSee(route('seller.product-category.create'), false)
            ->set('form.name', 'Lassi')->set('form.unit_label', '1 glass')
            ->set('form.price_rupees', '40')->set('form.stock_qty', '5')
            ->call('submit')
            ->assertHasErrors(['form.seller_category_id'])
            ->assertSee('Create a product category first, then choose it here.')
            ->assertDispatched('crud-focus-invalid', field: 'seller_category_id');

        $this->assertSame(0, Item::query()->count());
    }

    public function test_the_item_import_names_a_store_category(): void
    {
        $this->ownCategory($this->drinks, ItemKind::Product, null, 'Cold drinks');

        Livewire::test(ItemList::class)
            ->set('importFile', $this->sellerImportFile([['Cold drinks', 'Imported lassi', '', '', '1 glass', '40', '1']]))
            ->call('import')->assertHasNoErrors();
        $this->assertSame((int) $this->drinks->id, (int) Item::query()->where('name', 'Imported lassi')->sole()->category_id);

        Livewire::test(ItemList::class)
            ->set('importFile', $this->sellerImportFile([['No such shelf', 'Ghost', '', '', '1 glass', '40', '1']]))
            ->call('import');
        $this->assertSame(0, Item::query()->where('name', 'Ghost')->count());
    }

    public function test_categories_import_by_linked_category_name(): void
    {
        $this->store->categories()->attach($this->drinks->id);
        $csv = "name,linked_category,active,sort_order\nCold drinks,drinks,Yes,2\nJuices,Drinks,No,\n";

        Livewire::test(ProductCategoryList::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('cats.csv', $csv))
            ->call('import')->assertSet('importErrors', []);

        $this->assertSame(['Cold drinks' => true, 'Juices' => false],
            SellerCategory::query()->orderBy('name')->pluck('is_active', 'name')->all());

        // Not one of the store's registered categories: refused, nothing written.
        $csv = "name,linked_category,active,sort_order\nSpicy,Biryani,Yes,0\n";
        Livewire::test(ProductCategoryList::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('cats.csv', $csv))
            ->call('import');
        $this->assertSame(0, SellerCategory::query()->where('name', 'Spicy')->count());
    }

    public function test_the_backfill_gives_existing_items_store_categories(): void
    {
        $biryani = $this->makePublishedItem('Veg biryani');
        $juice = Item::query()->create([
            'seller_id' => $this->store->id, 'category_id' => $this->drinks->id, 'kind' => 'product',
            'name' => 'Juice', 'slug' => 'juice', 'unit_label' => '1 glass', 'price_paise' => 4000,
        ]);

        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_12_12_300002_backfill_seller_categories_from_items.php');
        $migration->up();
        $migration->up(); // idempotent

        $this->assertSame(2, SellerCategory::query()->count());
        $this->assertSame('Biryani', $biryani->refresh()->sellerCategory->name);
        $this->assertSame('Drinks', $juice->refresh()->sellerCategory->name);
        $this->assertSame(ItemKind::Product, $juice->sellerCategory->kind);
        $this->assertSame(2, DB::table('category_seller')->where('seller_id', $this->store->id)->count());
    }

    public function test_the_store_profile_groups_products_by_store_category(): void
    {
        $sweets = $this->ownCategory($this->category, ItemKind::Product, null, 'Zesty sweets');
        $sweets->update(['sort_order' => 1]);
        $drinks = $this->ownCategory($this->drinks, ItemKind::Product, null, 'Cool drinks');
        $drinks->update(['sort_order' => 2]);

        $this->makePublishedItem('Kaju katli')->update(['seller_category_id' => $sweets->id]);
        $this->makePublishedItem('Rose milk')->update(['seller_category_id' => $drinks->id]);

        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()
            ->assertSeeInOrder(['Zesty sweets', 'Kaju katli', 'Cool drinks', 'Rose milk']);
    }
}
