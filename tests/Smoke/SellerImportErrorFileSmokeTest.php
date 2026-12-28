<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Support\FieldLabel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ServiceList;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Meesho point 6: a seller's catalog import saves the good rows, skips the bad
 * ones and hands back an error file in the uploaded format, which the seller
 * fixes and uploads again.
 *
 *   php artisan test --filter=SellerImportErrorFileSmokeTest
 */
final class SellerImportErrorFileSmokeTest extends TestCase
{
    use BuildsASellerStore, MakesSubcategories, RefreshDatabase;

    private const PRICE = 'Price (₹): The price must be a number, such as 249 or 249.50.';

    private const SPICES = '"Spices" is not a subcategory of your category. Leave the cell empty, or ask ZooneOne to add it.';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildApprovedStore('import-errors', BusinessType::Product);
        $this->ownCategory($this->marketplaceCategory, name: 'Fruits');
    }

    public function test_a_mixed_file_saves_the_good_rows_and_skips_the_bad_ones(): void
    {
        $screen = $this->import('csv', $this->mixedRows());

        $saved = Item::query()->where('seller_id', $this->store->id)->orderBy('id')->get();
        $this->assertSame(['Mango', 'Apple', 'Grapes'], $saved->pluck('name')->all());
        // The same approval as a file with no bad row: each waits for ZooneOne.
        $this->assertSame([ItemStatus::PendingReview], $saved->pluck('status')->unique()->values()->all());

        $this->assertTrue($screen->get('showImport'));
        $this->assertSame('3 saved, 2 not saved. 3 products were sent to ZooneOne for approval.', $screen->get('importSummary'));
        $this->assertSame([3, 5], array_column($screen->get('importErrors'), 'line'));
        $screen->assertSee('3 saved, 2 not saved.')->assertSee('Download error file')->assertSee('The price must be a number');
        $this->assertNull($screen->get('importFile'), 'Pressing Import again must not save the good rows twice.');
    }

    public function test_the_error_file_lists_each_bad_row_in_the_uploaded_format_and_imports_back(): void
    {
        foreach (['csv', 'xlsx', 'xls'] as $format) {
            $screen = $this->import($format, $this->mixedRows());
            $download = $screen->call('downloadImportErrors')->effects['download'];
            $this->assertStringStartsWith('my-catalog-import-errors-', $download['name'], $format);
            $this->assertStringEndsWith(".{$format}", $download['name']);

            $rows = $this->read($format, base64_decode($download['content'], true));
            $this->assertSame([...$this->header(), 'Row', 'Error'], $rows[0], $format);
            $this->assertSame([...$this->mixedRows()[1], '3', self::PRICE], $rows[1], $format);
            $this->assertSame([...$this->mixedRows()[3], '5', self::SPICES], $rows[2], $format);
            $this->assertCount(3, $rows, $format);

            // Fixed in the error file itself, which then imports as it is.
            $rows[1][4] = '120';
            $rows[2][0] = 'Fruits';
            $fixed = $this->import($format, array_slice($rows, 1), $rows[0]);
            $fixed->assertSet('showImport', false)->assertSet('importSummary', null);
            $this->assertSame('2 rows imported. 2 products were sent to ZooneOne for approval.', $fixed->get('notice')['text'], $format);
            $this->assertSame(12000, (int) Item::query()->where('name', 'Banana')->sole()->price_paise);
            $this->assertSame(5, Item::query()->count());
            Item::query()->delete();
        }
    }

    public function test_when_every_row_is_bad_nothing_is_saved_and_the_file_is_offered(): void
    {
        $rows = $this->mixedRows();
        $screen = $this->import('xlsx', [$rows[1], $rows[3]]);

        $this->assertSame(0, Item::query()->count());
        $this->assertSame('0 saved, 2 not saved.', $screen->get('importSummary'));
        $this->assertNotNull($screen->get('importErrorFile'));
        $this->assertCount(3, $this->read('xlsx', base64_decode($screen->call('downloadImportErrors')->effects['download']['content'], true)));
    }

    public function test_a_wrong_header_or_unreadable_file_is_still_refused_whole(): void
    {
        $header = $this->header();
        unset($header[4]);
        $screen = $this->import('csv', [['Fruits', 'Mango']], array_values($header));

        $this->assertSame('The file is missing a "Price (₹)" column.', $screen->get('importFailure'));
        $this->assertNull($screen->get('importSummary'));
        $this->assertNull($screen->get('importErrorFile'));

        $screen->set('importFile', UploadedFile::fake()->createWithContent('catalog.xlsx', 'not a spreadsheet'))->call('import');
        $this->assertNotNull($screen->get('importFailure'));
        $this->assertNull($screen->get('importErrorFile'));
        $this->assertSame(0, Item::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('import-errors'));
    }

    public function test_a_sku_repeated_in_the_file_is_refused_after_its_first_row(): void
    {
        $rows = $this->mixedRows();
        $rows[1][4] = '45';
        $rows[1][2] = 'm-1';
        $screen = $this->import('csv', [$rows[0], $rows[1], $rows[2]]);

        $this->assertSame(['Mango', 'Apple'], Item::query()->orderBy('id')->pluck('name')->all());
        $this->assertSame([['line' => 3, 'field' => 'sku', 'message' => 'Row 2 of this file already uses this SKU. Each row needs its own SKU.']], $screen->get('importErrors'));
        $file = $this->read('csv', base64_decode($screen->call('downloadImportErrors')->effects['download']['content'], true));
        $this->assertSame('SKU: Row 2 of this file already uses this SKU. Each row needs its own SKU.', $file[1][count($file[1]) - 1]);
    }

    public function test_the_services_list_saves_its_good_rows_too(): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Service->value])->save();
        $this->ownCategory($this->marketplaceCategory, name: 'Cleaning');
        $csv = implode(',', ServiceList::IMPORT_COLUMNS)."\n"
            ."Cleaning,Sofa Cleaning,499,,60,90,yes,no,0,yes\n"
            ."Cleaning,Deep Cleaning,999,,120,60,yes,no,0,yes\n";

        $screen = Livewire::actingAs($this->owner->fresh())->test(ServiceList::class)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent('services.csv', $csv))->call('import');

        $this->assertSame(['Sofa Cleaning'], Item::query()->whereNull('parent_item_id')->pluck('name')->all());
        $this->assertSame('1 saved, 1 not saved.', $screen->get('importSummary'));
        $this->assertSame([3], array_column($screen->get('importErrors'), 'line'));
    }

    /** @return list<string> The import's own headings in words, plus a column of the seller's own. */
    private function header(): array
    {
        return [...array_values(FieldLabel::map(ItemList::IMPORT_COLUMNS)), 'Note'];
    }

    /** @return list<list<string>> Five rows: the 2nd (bad price) and 4th (unknown subcategory) are bad. */
    private function mixedRows(): array
    {
        $row = fn (string $sub, string $name, string $sku, string $price): array => [$sub, $name, $sku, '1 kg', $price, 'yes', '10', '', '', '', '', '', "note {$name}"];

        return [
            $row('Fruits', 'Mango', 'M-1', '349'),
            $row('Fruits', 'Banana', 'B-1', 'abc'),
            $row('Fruits', 'Apple', 'A-1', '199'),
            $row('Spices', 'Pepper', 'P-1', '99'),
            $row('Fruits', 'Grapes', 'G-1', '89'),
        ];
    }

    /**
     * @param  list<list<string>>  $rows
     * @param  list<string>|null  $header
     */
    private function import(string $format, array $rows, ?array $header = null): Testable
    {
        $file = UploadedFile::fake()->createWithContent("catalog.{$format}", $this->write($format, [$header ?? $this->header(), ...$rows]));

        return Livewire::actingAs($this->owner)->test(ItemList::class)->call('openImport')
            ->set('importFile', $file)->call('import');
    }

    /** @param  list<list<string>>  $rows */
    private function write(string $format, array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'imp');

        if ($format === 'csv') {
            $handle = fopen($path, 'wb');
            array_map(fn (array $row) => fputcsv($handle, $row), $rows);
            fclose($handle);
        } else {
            $book = new Spreadsheet;
            $book->getActiveSheet()->fromArray($rows, null, 'A1', true);
            ($format === 'xlsx' ? new Xlsx($book) : new Xls($book))->save($path);
        }

        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }

    /** @return list<list<string>> */
    private function read(string $format, string $bytes): array
    {
        $path = tempnam(sys_get_temp_dir(), 'err').'.'.$format;
        file_put_contents($path, $bytes);
        $reader = IOFactory::createReaderForFile($path);
        $sheet = $reader->load($path)->getActiveSheet()->toArray(null, false, false);
        @unlink($path);

        return array_map(fn (array $row): array => array_map(fn ($v): string => (string) $v, $row), $sheet);
    }
}
