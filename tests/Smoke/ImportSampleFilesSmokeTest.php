<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\UserRole;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Livewire\Crud\Import\ImportSampleWriter;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Support\FieldLabel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Modules\Admin\Category\Livewire\CategoryList;
use Modules\Admin\Cms\Livewire\CmsPageList;
use Modules\Admin\Gst\Livewire\GstRateList;
use Modules\Admin\Place\Livewire\PlaceList;
use Modules\Admin\SellingUnit\Livewire\SellingUnitList;
use Modules\Admin\Subscription\Livewire\PlanCouponList;
use Modules\Admin\Subscription\Livewire\SubscriptionPlanList;
use Modules\Seller\Catalog\Livewire\ItemList as SellerItemList;
use Modules\Seller\Catalog\Livewire\ServiceList;
use Modules\Seller\Catalog\Livewire\StockBoard;
use Modules\Seller\Lodging\Livewire\RoomTypeList;
use Modules\Seller\Marketing\Livewire\CouponList;
use Modules\Seller\TableBooking\Livewire\DiningTableList;
use Modules\Seller\Trader\Livewire\TraderProductList;
use PhpOffice\PhpSpreadsheet\IOFactory;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Finder\Finder;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\Smoke\Concerns\ReadsVisibleText;
use Tests\TestCase;

/**
 * "Download sample" on every CRUD-kit import screen: the button shows, the
 * xlsx header is the importer's column list in words, the example rows import
 * back cleanly, and the action is gated like the import itself.
 */
final class ImportSampleFilesSmokeTest extends TestCase
{
    use BuildsASellerStore, MakesSubcategories, ReadsVisibleText, RefreshDatabase;

    /** Every import-enabled list: class => [route, who opens it]. Not the stock board: its file is the store's own "Download stock". */
    private const SCREENS = [
        CategoryList::class => ['admin.category.index', 'admin'],
        CmsPageList::class => ['admin.cms.index', 'admin'],
        GstRateList::class => ['admin.gst.index', 'admin'],
        PlaceList::class => ['admin.place.index', 'admin'],
        SellingUnitList::class => ['admin.selling-unit.index', 'admin'],
        SubscriptionPlanList::class => ['admin.subscription.plan.index', 'admin'],
        PlanCouponList::class => ['admin.subscription.coupon.index', 'admin'],
        SellerItemList::class => ['seller.item.index', 'seller'],
        ServiceList::class => ['seller.service.index', 'seller'],
        CouponList::class => ['seller.coupon.index', 'seller'],
        DiningTableList::class => ['seller.table-booking.tables', 'seller'],
        RoomTypeList::class => ['seller.lodging.types', 'seller'],
        TraderProductList::class => ['seller.trader.products', 'seller'],
    ];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildApprovedStore('import-sample', BusinessType::Product);
        $this->admin = User::query()->create([
            'name' => 'Sample Admin', 'email' => 'sample-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);

        $produce = Category::query()->create([
            'business_type' => $this->vertical->value, 'name' => 'Produce', 'slug' => 'produce', 'sort_order' => 1, 'is_active' => true,
        ]);
        $this->ownCategory($produce, ItemKind::Product, null, 'Fruits');
        $this->ownCategory($produce, ItemKind::Service, null, 'Cleaning');

        // The banner sample names images already uploaded under banners/.
        Storage::fake('public');
        // A seller import's error file goes to the private disk.
        Storage::fake('local');
        Storage::disk('public')->put('banners/diwali-sale.jpg', 'jpg');
        Storage::disk('public')->put('banners/fresh-fruits.png', 'png');
    }

    public function test_every_import_screen_is_covered(): void
    {
        $found = [];

        foreach ((new Finder)->files()->in(base_path('modules'))->path('Livewire')->name('*.php') as $file) {
            $class = 'Modules\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

            if (class_exists($class) && is_subclass_of($class, DataTable::class)
                && ! (new ReflectionClass($class))->isAbstract()
                && in_array(WithCrudImport::class, class_uses_recursive($class), true)) {
                $found[] = $class;
            }
        }

        sort($found);
        $this->assertSame(collect(self::SCREENS)->keys()->push(StockBoard::class)->sort()->values()->all(), $found);
    }

    public function test_the_button_shows_and_the_sample_header_is_the_importers(): void
    {
        foreach (self::SCREENS as $class => [$route, $who]) {
            $this->storeSells($class);
            $this->actingAs($this->actor($who))->get(route($route))->assertOk()->assertSee('Download sample');

            $screen = Livewire::actingAs($this->actor($who))->test($class)->call('downloadImportSample');
            $download = $screen->effects['download'] ?? null;
            $this->assertNotNull($download, "{$class} produced no sample.");
            $this->assertStringEndsWith('-import-sample.xlsx', $download['name']);

            $config = $this->configOf($screen);
            $sheets = $this->sheetsOf($screen);
            $headings = array_values(FieldLabel::map($config->importColumns));
            $this->assertSame($headings, array_unique($headings), "{$class} has two columns with one heading.");
            $this->assertNotContains('Slug', $headings, $class);
            $this->assertSame($headings, $sheets['Import'][0], "{$class} header drifted.");
            $this->assertCount(3, $sheets['Import'], "{$class} needs two example rows.");
            $this->assertSame($headings, array_slice(array_column($sheets['Notes'], 0), 3), "{$class} notes.");
            $this->assertSame([], $this->machineText(json_encode($sheets, JSON_UNESCAPED_UNICODE)), "{$class} sample shows machine text.");
            $this->assertSame([], $this->machineText($this->visibleText($screen->call('openImport')->html())), "{$class} import window.");
        }
    }

    public function test_each_downloaded_sample_imports_back(): void
    {
        foreach (self::SCREENS as $class => [, $who]) {
            $this->storeSells($class);
            $this->assertRoundTrip($class, $who);
        }

        $this->assertSame(1, Item::query()->where('seller_id', $this->store->id)->where('slug', 'alphonso-mango')->count());
    }

    /** A file saved from an older sample has the keys as its header; it still imports. */
    public function test_a_file_with_the_old_key_headings_still_imports(): void
    {
        foreach (self::SCREENS as $class => [, $who]) {
            $this->storeSells($class);
            $screen = Livewire::actingAs($this->actor($who))->test($class);
            $rows = $this->sheetsOf($screen->call('downloadImportSample'))['Import'];
            $rows[0] = $this->configOf($screen)->importColumns;
            $this->assertImports($class, $who, 'old.csv', $this->csv($rows));
        }
    }

    /** Every refused cell is named by its heading, on the screen and in the report. */
    public function test_a_refused_file_is_explained_in_words(): void
    {
        foreach (self::SCREENS as $class => [, $who]) {
            $this->storeSells($class);

            foreach (['', '-5', str_repeat('x', 400)] as $cell) {
                $screen = Livewire::actingAs($this->actor($who))->test($class);
                $columns = $this->configOf($screen)->importColumns;
                $screen->call('openImport')
                    ->set('importFile', UploadedFile::fake()->createWithContent('bad.csv', $this->csv([$columns, ['x', ...array_fill(1, count($columns) - 1, $cell)]])))
                    ->call('import');
                $this->assertNotEmpty($screen->get('importErrors'), $class);
                $this->assertSame([], $this->machineText($this->visibleText($screen->html())), $class);
                $this->assertSame([], $this->machineText($this->bytesOf($screen->call('downloadImportErrors'))), "{$class} report.");
            }

            $screen->set('importFile', UploadedFile::fake()->createWithContent('short.csv', "Nothing\nuseful"))->call('import');
            $this->assertStringContainsString('The file is missing a', $screen->html());
            $this->assertSame([], $this->machineText($this->visibleText($screen->html())), "{$class} missing column.");
        }
    }

    public function test_the_sample_is_gated_like_the_import(): void
    {
        $snapshot = $this->snapshotFrom($this->actingAs($this->admin)->get(route('admin.gst.index')));
        $this->actingAs($this->owner);
        $this->callAction($snapshot, 'downloadImportSample')->assertForbidden();

        $snapshot = $this->snapshotFrom($this->actingAs($this->owner)->get(route('seller.coupon.index')));
        $this->actingAs($this->admin);
        $refused = $this->callAction($snapshot, 'downloadImportSample');
        $this->assertNotSame(200, $refused->status());
        $this->assertStringNotContainsString('import-sample.xlsx', (string) $refused->getContent());

        auth()->logout();
        $this->assertNotSame(200, $this->callAction($snapshot, 'downloadImportSample')->status());
    }

    public function test_a_leading_formula_character_is_neutralised(): void
    {
        $this->assertSame("'=1+1", ImportSampleWriter::safe('=1+1'));
        $this->assertSame("'-5", ImportSampleWriter::safe('-5'));
        $this->assertSame("'@x", ImportSampleWriter::safe('@x'));
        $this->assertSame('Mango', ImportSampleWriter::safe('Mango'));
    }

    private function assertRoundTrip(string $class, string $who): void
    {
        $bytes = $this->bytesOf(Livewire::actingAs($this->actor($who))->test($class)->call('downloadImportSample'));

        $this->assertImports($class, $who, 'sample.xlsx', $bytes);
    }

    private function assertImports(string $class, string $who, string $name, string $bytes): void
    {
        session()->forget(['success', 'error']);
        $screen = Livewire::actingAs($this->actor($who))->test($class)
            ->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent($name, $bytes))
            ->call('import')
            ->assertHasNoErrors();

        $this->assertSame([], $screen->get('importErrors'), "{$class} sample failed validation: ".json_encode($screen->get('importErrors')));
        $this->assertNull(session('error'), "{$class}: ".session('error'));
        // The panel closes only once every row is written.
        $this->assertFalse($screen->get('showImport'), "{$class} did not import its sample.");
    }

    /** @param  list<list<string>>  $rows */
    private function csv(array $rows): string
    {
        $handle = fopen('php://memory', 'r+b');

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);

        return (string) stream_get_contents($handle);
    }

    /** A store has one business type: the screen decides which. */
    private function storeSells(string $class): void
    {
        $type = [ServiceList::class => BusinessType::Service, DiningTableList::class => BusinessType::Food, RoomTypeList::class => BusinessType::Lodging, TraderProductList::class => BusinessType::MarketYard][$class] ?? BusinessType::Product;
        Category::query()->whereNull('parent_id')->update(['business_type' => $type->value]);
        $this->owner = $this->owner->fresh();
    }

    private function actor(string $who): User
    {
        return $who === 'admin' ? $this->admin : $this->owner;
    }

    private function configOf(Testable $screen): TableConfig
    {
        return (new ReflectionMethod($screen->instance(), 'tableConfig'))->invoke($screen->instance());
    }

    private function bytesOf(Testable $screen): string
    {
        return base64_decode((string) ($screen->effects['download']['content'] ?? ''), true) ?: '';
    }

    /** @return array<string, list<list<string>>> */
    private function sheetsOf(Testable $screen): array
    {
        $path = tempnam(sys_get_temp_dir(), 'sample').'.xlsx';
        file_put_contents($path, $this->bytesOf($screen));
        $book = IOFactory::load($path);
        $sheets = [];

        foreach ($book->getAllSheets() as $sheet) {
            $sheets[$sheet->getTitle()] = array_map(
                fn (array $row): array => array_map(fn ($v): string => (string) $v, $row),
                $sheet->toArray(null, false, false),
            );
        }

        $book->disconnectWorksheets();
        @unlink($path);

        return $sheets;
    }

    private function snapshotFrom(TestResponse $page): string
    {
        $page->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', (string) $page->getContent(), $match);
        $this->assertNotEmpty($match, 'No Livewire snapshot on the page.');

        return html_entity_decode($match[1], ENT_QUOTES);
    }

    private function callAction(string $snapshot, string $method): TestResponse
    {
        return $this->withHeaders(['X-Livewire' => '1'])->postJson(app(HandleRequests::class)->getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => (object) [],
                'calls' => [['path' => '', 'method' => $method, 'params' => []]],
            ]],
        ]);
    }
}
