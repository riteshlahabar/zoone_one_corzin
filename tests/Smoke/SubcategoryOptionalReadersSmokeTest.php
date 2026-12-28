<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Livewire\Crud\Config\TableConfig;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemListing;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Modules\Seller\Catalog\Livewire\ServiceList;
use Modules\Seller\Store\Livewire\StoreView;
use ReflectionMethod;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Items without a subcategory in the files, the seller's lists and the
 * customer's shop: found under the main category, never under a subcategory.
 *
 *   php artisan test tests/Smoke/SubcategoryOptionalReadersSmokeTest.php
 */
final class SubcategoryOptionalReadersSmokeTest extends TestCase
{
    use BuildsACustomerBasket, MakesSubcategories, ReadsAnExport, RefreshDatabase;

    private const NEEDS = 'needs a subcategory, because size, colour and other options depend on it. Fill in the subcategory on its own row, or choose it on its edit screen.';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildBasketFixture('main-category');
        $this->makePublishedItem('Chicken biryani');
    }

    public function test_an_import_takes_an_empty_a_filled_and_refuses_a_wrong_subcategory(): void
    {
        $screen = $this->import(ItemList::class, ",Plain rice,,1 kg,60,yes,5,,,,,\nBiryani,Egg biryani,,1 kg,160,yes,5,,,,,\nTandoor,Naan,,1 kg,30,yes,5,,,,,\n");

        $this->assertSame([(int) $this->marketplaceCategory->id, (int) $this->category->id], [$this->categoryOf('Plain rice'), $this->categoryOf('Egg biryani')]);
        $this->assertSame(['"Tandoor" is not a subcategory of your category. Leave the cell empty, or ask ZooneOne to add it.'], array_column($screen->get('importErrors'), 'message'));
        $this->assertSame(0, Item::query()->where('name', 'Naan')->count());

        // An empty cell on a known product leaves it in its subcategory.
        $this->assertSame([], $this->import(ItemList::class, ",Egg biryani,,1 kg,170,yes,5,,,,,\n")->get('importErrors'));
        $this->assertSame([(int) $this->category->id, 17000], [$this->categoryOf('Egg biryani'), (int) Item::query()->where('name', 'Egg biryani')->sole()->price_paise]);
    }

    public function test_a_product_with_variant_rows_needs_one_in_the_file(): void
    {
        $screen = $this->import(ItemList::class, ",Plain rice,,1 kg,60,yes,5,,,,,\n,,,5 kg,280,yes,5,Plain rice,,,,\n,Salt,,1 kg,20,yes,5,,,,,\n");

        $this->assertSame([[2, '"Plain rice" '.self::NEEDS], [3, '"Plain rice" '.self::NEEDS]], array_map(fn (array $e): array => [$e['line'], $e['message']], $screen->get('importErrors')));
        $this->assertSame(['Chicken biryani', 'Salt'], Item::query()->orderBy('id')->pluck('name')->all());

        // The same for a variant row of a product already saved without one.
        $screen = $this->import(ItemList::class, ",,,5 kg,90,yes,5,Salt,,,,\n");
        $this->assertSame(['"Salt" '.self::NEEDS], array_column($screen->get('importErrors'), 'message'));

        $this->assertSame([], $this->import(ItemList::class, "Biryani,Plain rice,,1 kg,60,yes,5,,,,,\n,,,5 kg,280,yes,5,Plain rice,,,,\n")->get('importErrors'));
        $this->assertSame(1, Item::query()->where('name', 'Plain rice')->whereNull('parent_item_id')->sole()->variants()->count());
    }

    /** An approved product gets its subcategory and a pack in one file, and again while they wait. */
    public function test_a_subcategory_waiting_for_approval_takes_variant_rows(): void
    {
        $item = $this->published('Salt');
        $this->assertSame([], $this->import(ItemList::class, "Biryani,Salt,,1 kg,100,yes,5,,,,,\n,,,5 kg,90,yes,5,Salt,,,,\n")->get('importErrors'));
        $this->assertSame([], $this->import(ItemList::class, ",Salt,,1 kg,110,yes,5,,,,,\n,,,10 kg,170,yes,5,Salt,,,,\n")->get('importErrors'));
        $this->assertSame([(int) $this->marketplaceCategory->id, 11000, 0], [(int) $item->refresh()->category_id, (int) $item->price_paise, $item->variants()->count()]);

        $this->approveProduct($item);
        $this->assertSame([(int) $this->category->id, ['5 kg', '10 kg']], [(int) $item->refresh()->category_id, $item->variants()->orderBy('id')->pluck('unit_label')->all()]);
    }

    public function test_the_export_leaves_the_cell_empty_and_imports_back(): void
    {
        $this->import(ItemList::class, ",Plain rice,,1 kg,60,yes,5,,,,,\n");
        $rows = fn (): array => Item::query()->orderBy('id')->get(['id', 'category_id', 'name', 'price_paise', 'status', 'stock_qty'])->toArray();
        $before = $rows();
        $csv = $this->csvFrom(Livewire::actingAs($this->owner)->test(ItemList::class)->call('export', 'csv'));

        $cells = collect(explode("\n", trim($csv)))->map(fn (string $line): array => str_getcsv($line))->pluck(0, 1);
        $this->assertSame(['', 'Biryani'], [$cells['Plain rice'], $cells['Chicken biryani']]);

        $screen = Livewire::actingAs($this->owner)->test(ItemList::class)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent('my-catalog.csv', $csv))->call('import');
        $this->assertSame([[], false], [$screen->get('importErrors'), $screen->get('showImport')]);
        $this->assertSame($before, $rows());
    }

    public function test_the_sample_of_a_store_without_subcategories_imports(): void
    {
        $this->category->update(['is_active' => false]);
        $screen = Livewire::actingAs($this->owner)->test(ItemList::class);
        $sample = (new ReflectionMethod($screen->instance(), 'ownItemSample'))->invoke($screen->instance());

        $this->assertSame(['', ''], [$sample[0]['subcategory'], $sample[1]['variant_of'] ?? '']);
        $bytes = base64_decode((string) $screen->call('downloadImportSample')->effects['download']['content'], true);
        $screen->call('openImport')->set('importFile', UploadedFile::fake()->createWithContent('sample.xlsx', $bytes))->call('import');
        $this->assertSame([], $screen->get('importErrors'));
        $this->assertSame((int) $this->marketplaceCategory->id, $this->categoryOf('Alphonso Mango'));
    }

    public function test_the_sellers_list_filters_the_items_without_one(): void
    {
        $this->import(ItemList::class, ",Plain rice,,1 kg,60,yes,5,,,,,\n");
        $screen = Livewire::actingAs($this->owner)->test(ItemList::class);
        $config = (new ReflectionMethod($screen->instance(), 'tableConfig'))->invoke($screen->instance());
        $this->assertInstanceOf(TableConfig::class, $config);
        $options = collect($config->filters)->firstWhere('key', 'category_id')->options;
        $this->assertSame([(int) $this->marketplaceCategory->id => 'No subcategory', (int) $this->category->id => 'Biryani'], $options);

        $screen->set('filters.category_id', (string) $this->marketplaceCategory->id)->assertSee('Plain rice')->assertDontSee('Chicken biryani')
            ->set('filters.category_id', (string) $this->category->id)->assertDontSee('Plain rice')->assertSee('Chicken biryani');
        // My store counts it under the main category.
        Livewire::actingAs($this->owner)->test(StoreView::class, ['id' => $this->store->id])->assertSeeText('Subcategories: Biryani · 2 items');
    }

    public function test_customers_find_order_and_pay_the_right_commission_for_it(): void
    {
        $item = $this->published('Plain rice');
        CommissionSlab::query()->create(['name' => 'Category', 'category_id' => $this->marketplaceCategory->id, 'rate_bps' => 700, 'effective_from' => IstDate::today(), 'is_active' => true]);

        $listing = Livewire::test(ItemListing::class, ['category' => $this->marketplaceCategory->slug])->assertSee('Plain rice')->assertSee('Chicken biryani');
        $listing->set('subs', [(string) $this->category->id])->assertDontSee('Plain rice')->assertSee('Chicken biryani');
        Livewire::test(ItemListing::class, ['category' => 'biryani'])->assertDontSee('Plain rice');
        $this->get(route('customer.search', ['q' => 'plain rice']))->assertOk()->assertSeeText('Plain rice');
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()->assertSeeText('Plain rice');
        $this->get(route('customer.item', ['id' => $item->id]))->assertOk()->assertSeeText('Marketplace product')->assertSeeText('Chicken biryani');

        $items = app(ItemRepositoryContract::class);
        $this->assertSame(['Chicken biryani'], $items->relatedPubliclyListed($item)->pluck('name')->all());
        $this->assertSame([], $items->relatedPubliclyListed(Item::query()->where('name', 'Chicken biryani')->sole())->pluck('name')->all());

        $order = app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($this->addToBasket($item, 2)->refresh(), $this->makeAddress()));
        $line = $order->lines()->sole();
        $this->assertSame([700, 1400], [(int) $line->commission_rate_bps, (int) $line->commission_paise]);
        // ZooneOne cannot delete the main category away from under it.
        $this->assertNotSame([], array_filter(app(CatalogRepositoryContract::class)->categoryReferences($this->marketplaceCategory)));
    }

    public function test_a_service_goes_without_one_on_the_form_in_the_file_and_at_the_customer(): void
    {
        Item::query()->delete();
        $this->marketplaceCategory->update(['business_type' => BusinessType::Service->value]);
        $this->actingAs($this->owner->fresh());

        Livewire::test(ServiceForm::class)->assertSeeText('Optional. Without a subcategory, the service is listed under Marketplace product.')
            ->assertSeeText('Need another subcategory? Contact ZooneOne.')->assertDontSeeText('Subcategory is required for')
            ->set('form.name', 'Tap repair')->set('form.price_rupees', '299')
            ->set('form.duration_min_minutes', '30')->set('form.duration_max_minutes', '60')->set('form.service_location', 'customer')
            ->call('submit')->assertHasNoErrors();
        $service = Item::query()->where('name', 'Tap repair')->sole();
        $this->assertSame([(int) $this->marketplaceCategory->id, ItemKind::Service, ItemStatus::Published], [(int) $service->category_id, $service->kind, $service->status]);
        $this->assertSame([(int) $this->marketplaceCategory->id], $service->packages()->pluck('category_id')->map(fn ($id): int => (int) $id)->all());
        Livewire::test(ServiceForm::class, ['id' => $service->id])->assertSet('form.category_id', '')->call('submit')->assertHasNoErrors();

        $screen = $this->import(ServiceList::class, ",Fan repair,199,,30,60,yes,no,,yes\nBiryani,Fan cleaning,99,,30,60,yes,no,,yes\nTandoor,Fan painting,99,,30,60,yes,no,,yes\n");
        $this->assertCount(1, $screen->get('importErrors'));
        $this->assertSame([(int) $this->marketplaceCategory->id, (int) $this->category->id], [$this->categoryOf('Fan repair'), $this->categoryOf('Fan cleaning')]);
        $csv = $this->csvFrom(Livewire::test(ServiceList::class)->call('export', 'csv'));
        $cells = collect(explode("\n", trim($csv)))->map(fn (string $line): array => str_getcsv($line))->pluck(1, 0);
        $this->assertSame(['', 'Biryani'], [$cells['Tap repair'], $cells['Fan cleaning']]);

        $this->get(route('customer.services.show', ['id' => $service->id]))->assertOk()->assertSeeText('Tap repair');
        $this->get(route('customer.services.category', ['category' => $this->marketplaceCategory->slug]))->assertOk()->assertSeeText('Smoke Kitchen');
        $this->get(route('customer.search', ['q' => 'tap repair']))->assertOk()->assertSeeText('Tap repair');
    }

    private function published(string $name): Item
    {
        $this->import(ItemList::class, ",{$name},,1 kg,100,yes,5,,,,,\n");

        return $this->approveProduct(Item::query()->where('name', $name)->sole());
    }

    private function categoryOf(string $name): int
    {
        return (int) Item::query()->whereNull('parent_item_id')->where('name', $name)->sole()->category_id;
    }

    /** @param  class-string  $list */
    private function import(string $list, string $rows): Testable
    {
        return Livewire::actingAs($this->owner->fresh())->test($list)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent('file.csv', implode(',', $list::IMPORT_COLUMNS)."\n".$rows))->call('import');
    }
}
