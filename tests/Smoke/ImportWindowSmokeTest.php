<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\ItemStatus;
use App\Enums\UserRole;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Models\GstRate;
use App\Models\Item;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Gst\Livewire\GstRateList;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * The import window says everything itself: where the sample is, and why a
 * file was refused. Plus the Food store's own columns, examples and notice.
 *
 *   php artisan test tests/Smoke --filter=ImportWindowSmokeTest
 */
final class ImportWindowSmokeTest extends TestCase
{
    use BuildsASellerStore, MakesSubcategories, RefreshDatabase;

    private const ALERT = '/<div[^>]*role="alert"[^>]*data-import-failure[^>]*>\s*<p[^>]*>(.*?)<\/p>/s';

    private function store(BusinessType $type): void
    {
        // Error files go to the private disk.
        Storage::fake('local');
        $this->buildApprovedStore('window', $type);
        $this->ownCategory($this->marketplaceCategory, name: 'Starters');
    }

    public function test_the_tests_never_touch_a_real_database(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_the_window_offers_the_sample_on_both_panels(): void
    {
        $this->store(BusinessType::Product);

        foreach ([[$this->admin(), GstRateList::class], [$this->owner, ItemList::class]] as [$user, $class]) {
            $screen = Livewire::actingAs($user)->test($class)
                ->assertSeeHtml('data-import-sample')
                ->assertDontSeeHtml('data-import-window-sample')
                ->call('openImport')
                ->assertSeeHtml('data-import-sample')
                ->assertSeeHtml('data-import-window-sample')
                ->assertSee('Download sample Excel')
                ->call('downloadImportSample');

            $this->assertStringEndsWith('-import-sample.xlsx', $screen->effects['download']['name']);
            $this->assertTrue($screen->get('showImport'));
        }
    }

    public function test_a_refusal_shows_inside_the_window_until_it_is_dealt_with(): void
    {
        $this->store(BusinessType::Food);
        $bad = "subcategory,name,slug,sku,unit_label,price_rupees,is_in_stock,stock_qty,variant_of,purchase_rupees,hsn_code,max_per_order,food_type\n"
            ."Starters,Paneer Tikka,,PT-1,1 plate,180,yes,,,,,,veg\n";
        $good = str_replace('PT-1', '', $bad);

        // A refused row is named in the window, with the error file to fix it in.
        $screen = $this->import($bad);
        $this->assertRowRefused($screen, 'A food item has no SKU.');
        $this->assertSame(0, Item::query()->count());

        // A file that cannot be read is still refused whole. A new file, then reopening, each clear it.
        $screen->set('importFile', $this->file('Nothing'));
        $this->assertNull($screen->get('importFailure'));
        $screen->call('import')->assertDispatched('import-refused');
        $this->assertStringContainsString('The file is missing a', $screen->get('importFailure'));
        $screen->call('closeImport')->call('openImport')->assertDontSeeHtml('data-import-failure>')->assertDontSee('not saved');

        // The same row imports once what it lacked is there.
        $tandoor = str_replace('Starters', 'Tandoor', $good);
        $screen->set('importFile', $this->file($tandoor))->call('import');
        $this->assertRowRefused($screen, '"Tandoor" is not a subcategory of your category. Leave the cell empty, or ask ZooneOne to add it.');
        $this->ownCategory($this->marketplaceCategory, name: 'Tandoor');
        $screen->set('importFile', $this->file($tandoor))->call('import')->assertSet('importFailure', null)->assertSet('showImport', false);
        Item::query()->sole()->delete();

        // A file that still has the two columns, left blank, imports.
        $screen->call('openImport')->set('importFile', $this->file($good))->call('import')->assertSet('showImport', false);
        $this->assertSame('1 row imported. 1 dish was sent to ZooneOne for approval.', $screen->get('notice')['text']);
        $item = Item::query()->sole();
        $this->assertNull($item->sku);
        $this->assertNull($item->stock_qty);
    }

    public function test_an_unexpected_error_is_not_shown_to_the_user(): void
    {
        $this->store(BusinessType::Food);
        Item::creating(fn () => DB::select('select * from secret_table'));

        $screen = $this->import("subcategory,name,slug,unit_label,price_rupees,is_in_stock,variant_of,purchase_rupees,hsn_code,max_per_order,food_type\n"
            .'Starters,Paneer Tikka,,1 plate,180,yes,,,,,veg');
        $this->assertRowRefused($screen, ImportRefusal::UNEXPECTED);
        $screen->assertDontSee('secret_table')->assertDontSee('SQLSTATE');

        // The same on a screen that imports every row or none.
        GstRate::creating(fn () => DB::select('select * from secret_table'));
        $screen = Livewire::actingAs($this->admin())->test(GstRateList::class)->call('openImport')
            ->set('importFile', $this->file("name,percent,is_active\nGST 7,7,yes"))->call('import');
        $this->assertRefused($screen, 'The import failed and nothing was saved: '.ImportRefusal::UNEXPECTED);
    }

    public function test_only_our_own_refusals_pass_through(): void
    {
        $this->assertSame('Plain words.', ImportRefusal::message(new InvalidArgumentException('Plain words.')));
        $this->assertSame(ImportRefusal::UNEXPECTED, ImportRefusal::message(new \PDOException('SQLSTATE[HY000]')));
        $this->assertSame(ImportRefusal::UNEXPECTED, ImportRefusal::message(new \TypeError('Argument #1')));

        try {
            app('db')->connection('nowhere');
            $this->fail('An unknown connection must throw.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(ImportRefusal::UNEXPECTED, ImportRefusal::message($e), 'A library exception passed through.');
        }
    }

    public function test_only_a_food_store_is_not_asked_for_sku_and_stock(): void
    {
        $this->store(BusinessType::Food);
        $screen = Livewire::actingAs($this->owner)->test(ItemList::class)->call('openImport');
        $this->assertSame([false, false], $this->asksFor($screen));

        $bytes = base64_decode($screen->call('downloadImportSample')->effects['download']['content'], true);
        $header = $this->headerOf($bytes);
        $this->assertNotContains('SKU', $header);
        $this->assertNotContains('Stock quantity', $header);
        $this->assertCount(count(ItemList::IMPORT_COLUMNS) - 2, $header);

        $screen->set('importFile', UploadedFile::fake()->createWithContent('sample.xlsx', $bytes))
            ->call('import')->assertSet('importFailure', null)->assertSet('showImport', false);
        $this->assertSame(2, Item::query()->count());

        $this->marketplaceCategory->update(['business_type' => BusinessType::Product->value]);
        $this->assertSame([true, true], $this->asksFor(
            Livewire::actingAs($this->owner->fresh())->test(ItemList::class)->call('openImport'),
        ));
    }

    public function test_the_no_plan_notice_agrees_with_what_a_save_does(): void
    {
        $this->store(BusinessType::Food);
        SubscriptionPlan::query()->create(['name' => 'Starter', 'price_paise' => 49900, 'duration_days' => 30, 'duration_months' => 1, 'is_active' => true]);

        $screen = $this->import("subcategory,name,slug,unit_label,price_rupees,is_in_stock,variant_of,purchase_rupees,hsn_code,max_per_order,food_type\n"
            .'Starters,Paneer Tikka,,1 plate,180,yes,,,,,veg');

        // A new dish goes to ZooneOne for approval (82e747a0), plan or no plan.
        $this->assertSame(ItemStatus::PendingReview, Item::query()->sole()->status);
        $this->assertSame('1 row imported. 1 dish was sent to ZooneOne for approval.', $screen->get('notice')['text']);
        $screen->assertSee('You need an active subscription plan to publish your store.')
            ->assertSee('Customers see it only while your store is published.')
            ->assertDontSee('drafts');
    }

    public function test_the_item_form_gives_dish_examples_to_food_stores_only(): void
    {
        $this->store(BusinessType::Food);
        Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->assertSee('Paneer Butter Masala')->assertDontSee('apsicum')->assertDontSee('Farm Fresh');

        $this->marketplaceCategory->update(['business_type' => BusinessType::Product->value]);
        Livewire::actingAs($this->owner->fresh())->test(ItemForm::class)
            ->assertSee('Green Capsicum')->assertDontSee('Paneer');
    }

    private function import(string $csv): Testable
    {
        return Livewire::actingAs($this->owner)->test(ItemList::class)->call('openImport')
            ->set('importFile', $this->file($csv))->call('import');
    }

    private function file(string $csv): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('items.csv', $csv);
    }

    /** The window is still open, says why once, and nothing is left on the page behind it. */
    private function assertRefused(Testable $screen, string $message): void
    {
        $this->assertTrue($screen->get('showImport'));
        $this->assertNull($screen->get('notice'));
        $this->assertNull(session('error'));
        $this->assertSame(1, preg_match_all(self::ALERT, $screen->html(), $found));
        $this->assertSame($message, html_entity_decode($found[1][0], ENT_QUOTES));
        $screen->assertDontSee('secret_table')->assertDontSee('SQLSTATE');
    }

    /** A one-row file whose row was not saved: the window stays open, names why, and offers the error file. */
    private function assertRowRefused(Testable $screen, string $reason): void
    {
        $this->assertTrue($screen->get('showImport'));
        $this->assertNull($screen->get('importFailure'));
        $this->assertSame('0 saved, 1 not saved.', $screen->get('importSummary'));
        $this->assertSame([$reason], array_column($screen->get('importErrors'), 'message'));
        $screen->assertSee($reason)->assertSee('Download error file');
    }

    /** @return array{0: bool, 1: bool} whether the window lists SKU, and Stock quantity */
    private function asksFor(Testable $screen): array
    {
        preg_match_all('/<span class="badge badge-light-primary me-1 mb-1">(.*?)<\/span>/', $screen->html(), $found);
        $this->assertContains('Name', $found[1]);

        return [in_array('SKU', $found[1], true), in_array('Stock quantity', $found[1], true)];
    }

    /** @return list<string> */
    private function headerOf(string $bytes): array
    {
        $path = tempnam(sys_get_temp_dir(), 'window').'.xlsx';
        file_put_contents($path, $bytes);
        $header = IOFactory::load($path)->getSheet(0)->toArray()[0];
        @unlink($path);

        return $header;
    }

    private function admin(): User
    {
        return User::query()->where('role', UserRole::Admin->value)->firstOrFail();
    }
}
