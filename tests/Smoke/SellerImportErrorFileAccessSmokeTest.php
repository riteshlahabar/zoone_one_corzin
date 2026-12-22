<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\ApproveSellerAction;
use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Concerns\WithRowByRowImport;
use App\Livewire\Crud\DataTable;
use App\Livewire\Crud\Import\ImportErrorFile;
use App\Models\GstRate;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleComponents\Checksum;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Modules\Admin\Gst\Livewire\GstRateList;
use Modules\Seller\Catalog\Livewire\ItemList;
use Symfony\Component\Finder\Finder;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Who may download a seller import's error file (its store, and its staff with
 * the products permission; nobody else), that no admin import changed, and
 * that the files are gone after a day.
 *
 *   php artisan test --filter=SellerImportErrorFileAccessSmokeTest
 */
final class SellerImportErrorFileAccessSmokeTest extends TestCase
{
    use BuildsASellerStore, BuildsSellerStaff, MakesSubcategories, RefreshDatabase;

    private const BAD_FILE = "subcategory,name,slug,sku,unit_label,price_rupees,is_in_stock,stock_qty,variant_of,purchase_rupees,hsn_code,max_per_order,food_type\n"
        ."Fruits,Banana,,B-1,1 kg,abc,yes,5,,,,,\n";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildApprovedStore('error-access', BusinessType::Product);
        $this->ownCategory($this->marketplaceCategory, name: 'Fruits');
    }

    public function test_another_store_cannot_download_the_error_file(): void
    {
        $name = $this->importBadFile();
        Storage::disk('local')->assertExists("import-errors/store-{$this->store->id}/{$name}");
        $snapshot = $this->pageWithErrorFile($name);

        $this->actingAs($this->owner);
        $this->assertDownloaded($this->press($snapshot));

        // The owner of another store, replaying this store's screen, gets nothing.
        $rival = $this->rivalStore();
        $this->actingAs($rival->owner);
        $refused = $this->press($snapshot);
        $this->assertNull($refused->json('components.0.effects.download'));
        $this->assertSame('seller-store-switched', $refused->json('components.0.effects.dispatches.0.name'));

        // Their own screen cannot be pointed at the file, and looks only in their own folder.
        try {
            Livewire::actingAs($rival->owner)->test(ItemList::class)->set('importErrorFile', $name);
            $this->fail('The error file name must be locked.');
        } catch (CannotUpdateLockedPropertyException) {
        }

        $files = app(ImportErrorFile::class);
        $this->assertNull($files->download("store-{$rival->id}", $name, 'x'));
        $this->assertNull($files->download("store-{$rival->id}", "../store-{$this->store->id}/{$name}", 'x'));
        $this->assertNotNull($files->download("store-{$this->store->id}", $name, 'x'));
    }

    public function test_staff_need_the_products_permission(): void
    {
        $snapshot = $this->pageWithErrorFile($this->importBadFile());

        $this->actingAs($this->makeStaff([StaffPermission::Orders])->user);
        $this->press($snapshot)->assertForbidden();

        $this->actingAs($this->makeStaff([StaffPermission::Products])->user);
        $this->assertDownloaded($this->press($snapshot));
    }

    public function test_the_admin_import_is_unchanged(): void
    {
        $this->assertSame([], $this->adminScreensImportingRowByRow());

        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $screen = Livewire::actingAs($admin)->test(GstRateList::class)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent('gst.csv', "name,percent,is_active\nGST 7,7,yes\nGST 9,abc,yes\n"))
            ->call('import');

        // One bad row still stops the whole file, with the same report as before.
        $this->assertSame(0, GstRate::query()->whereIn('name', ['GST 7', 'GST 9'])->count());
        $this->assertSame('1 of 2 rows failed. Nothing was imported — download the report, fix those rows and upload again.', $screen->get('importSummary'));
        $this->assertFalse(property_exists($screen->instance(), 'importErrorFile'));
        $screen->assertSee('Download failed rows')->assertDontSee('Download error file');
        $report = $screen->call('downloadImportErrors')->effects['download'];
        $this->assertMatchesRegularExpression('/^gst-rates-import-errors-.*\.csv$/', $report['name']);
        $this->assertStringContainsString('Row,Field,"Why it failed"', base64_decode($report['content'], true));
        $this->assertSame([], Storage::disk('local')->allFiles('import-errors'));

        $screen->set('importFile', UploadedFile::fake()->createWithContent('gst.csv', "name,percent,is_active\nGST 7,7,yes\n"))
            ->call('import')->assertSet('showImport', false);
        $this->assertSame(1, GstRate::query()->where('name', 'GST 7')->count());
    }

    public function test_error_files_older_than_a_day_are_deleted_nightly(): void
    {
        $disk = Storage::disk('local');
        $disk->put('import-errors/store-1/old.csv', 'x');
        $disk->put('import-errors/store-2/new.xlsx', 'x');
        touch($disk->path('import-errors/store-1/old.csv'), now()->subHours(25)->getTimestamp());

        $this->artisan('import-errors:prune')->expectsOutputToContain('Pruned 1')->assertSuccessful();
        $disk->assertMissing('import-errors/store-1/old.csv');
        $disk->assertExists('import-errors/store-2/new.xlsx');

        $event = collect(app(Schedule::class)->events())->first(fn ($e): bool => str_contains((string) $e->command, 'import-errors:prune'));
        $this->assertSame('55 2 * * *', $event?->expression);
        $this->assertSame('Asia/Kolkata', $event->timezone);
    }

    private function importBadFile(): string
    {
        $screen = Livewire::actingAs($this->owner)->test(ItemList::class)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent('catalog.csv', self::BAD_FILE))->call('import');
        $this->assertSame('0 saved, 1 not saved.', $screen->get('importSummary'));

        return (string) $screen->get('importErrorFile');
    }

    /** The owner's list page as it stands after that import: the error file named in its state. */
    private function pageWithErrorFile(string $name): string
    {
        $page = $this->actingAs($this->owner)->get(route('seller.item.index'))->assertOk();
        $this->assertSame(1, preg_match('/wire:snapshot="([^"]+)"/', (string) $page->getContent(), $match));
        $snapshot = json_decode(html_entity_decode($match[1], ENT_QUOTES), true);
        unset($snapshot['checksum']);
        $snapshot['data']['importErrorFile'] = $name;
        $snapshot['checksum'] = Checksum::generate($snapshot);

        return (string) json_encode($snapshot);
    }

    private function press(string $snapshot): TestResponse
    {
        return $this->withHeaders(['X-Livewire' => '1'])->postJson(app(HandleRequests::class)->getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['path' => '', 'method' => 'downloadImportErrors', 'params' => []]]]],
        ]);
    }

    private function assertDownloaded(TestResponse $response): void
    {
        $response->assertOk();
        $download = $response->json('components.0.effects.download');
        $this->assertNotNull($download, 'No error file came back.');
        $this->assertStringContainsString('The price must be a number', (string) base64_decode($download['content'], true));
    }

    /** @return list<string> */
    private function adminScreensImportingRowByRow(): array
    {
        $found = [];

        foreach ((new Finder)->files()->in(base_path('modules/Admin'))->path('Livewire')->name('*.php') as $file) {
            $class = 'Modules\\Admin\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            $traits = class_exists($class) && is_subclass_of($class, DataTable::class) ? class_uses_recursive($class) : [];

            if (in_array(WithCrudImport::class, $traits, true) && in_array(WithRowByRowImport::class, $traits, true)) {
                $found[] = $class;
            }
        }

        return $found;
    }

    private function rivalStore(): Seller
    {
        $owner = User::query()->create([
            'name' => 'Rival Seller', 'email' => 'rival-owner@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $rival = Seller::query()->create([
            'user_id' => $owner->id, 'category_id' => $this->marketplaceCategory->id,
            'store_name' => 'Rival Store', 'slug' => 'rival-store', 'phone' => '9900110033',
            'address_line' => '2 Test Road', 'city' => 'Pune', 'district' => 'Pune', 'state' => 'Maharashtra',
            'pincode' => '411001', 'lat' => '18.52', 'lng' => '73.85', 'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
        $this->giveVerifiedKyc($rival);
        app(ApproveSellerAction::class)->handle($rival, User::query()->where('role', UserRole::Admin->value)->firstOrFail());

        return $rival->refresh();
    }
}
