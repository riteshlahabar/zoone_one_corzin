<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\SyncItemVariantsAction;
use App\Actions\Catalog\WithdrawListingAction;
use App\Livewire\Crud\TextSheet;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\StockBoard;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Meesho point 2, the stock file: "Download stock" (SKU, Item,
 * Variant/Portion, Current qty, New qty), edited and sent back with "Upload
 * stock", which changes only quantities, by SKU, within the open store.
 *
 *   php artisan test --filter=StockFileSmokeTest
 */
final class StockFileSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    private const HEADER = ['SKU', 'Item', 'Variant/Portion', 'Current qty', 'New qty'];

    private Item $rice;

    private Item $shirt;

    protected function setUp(): void
    {
        parent::setUp();

        // The error file goes to the private disk.
        Storage::fake('local');
        $this->buildBasketFixture('stock-file');
        $this->rice = $this->makePublishedItem('Rice');
        $this->rice->update(['sku' => 'RICE-1', 'stock_qty' => 10]);
        $this->shirt = $this->variable('Cotton shirt', ['Red' => 2, 'Blue' => 3]);
    }

    public function test_the_download_has_the_stock_columns_in_every_format(): void
    {
        $rival = $this->makeRivalItem($this->makeRivalStore('stock-file'));
        $rival->update(['sku' => 'RIVAL-1', 'stock_qty' => 4]);

        $board = Livewire::actingAs($this->owner)->test(StockBoard::class);
        $expected = [
            self::HEADER,
            ['SH-RED', 'Cotton shirt', 'Red', '2', ''],
            ['SH-BLUE', 'Cotton shirt', 'Blue', '3', ''],
            ['RICE-1', 'Rice', '', '10', ''],
        ];

        foreach (['xlsx', 'xls'] as $format) {
            $this->assertSame($expected, $this->sheetRows($board->call('downloadStock', $format), $format), $format);
        }

        $csv = $board->call('downloadStock', 'csv')->effects['download'];
        $this->assertMatchesRegularExpression('/^my-stock-file-\d{2}-\d{2}-\d{4}-\d{4}\.csv$/', $csv['name']);
        $lines = array_map('str_getcsv', explode("\n", trim(substr((string) base64_decode($csv['content'], true), 3))));
        $this->assertSame($expected, $lines);

        // Nothing but CSV, XLSX and XLS.
        $this->assertNull($board->call('downloadStock', 'pdf')->effects['download'] ?? null);
    }

    public function test_the_upload_updates_by_sku_and_skips_rows_without_a_new_qty(): void
    {
        $board = $this->upload('stock.csv', "SKU,Item,Variant/Portion,Current qty,New qty\n"
            ."SH-RED,Cotton shirt,Red,2,5\n"
            ."sh-blue,Cotton shirt,Blue,3,0\n"
            ."RICE-1,Rice,,10,\n");

        $board->assertSet('showImport', false);
        $this->assertSame('2 updated, 0 not updated.', $board->get('notice')['text']);
        [$red, $blue] = $this->shirt->variants()->get()->all();
        $this->assertSame([5, 0, 10], [$red->stock_qty, $blue->stock_qty, $this->rice->refresh()->stock_qty]);

        $this->upload('stock.csv', "SKU,New qty\nRICE-1,\n");
        $this->assertSame(10, $this->rice->refresh()->stock_qty);
    }

    public function test_unknown_rival_withdrawn_and_bad_rows_go_to_the_error_file(): void
    {
        $rival = $this->makeRivalItem($this->makeRivalStore('stock-file'));
        $rival->update(['sku' => 'RIVAL-1', 'stock_qty' => 4]);
        $hidden = $this->makePublishedItem('Hidden tea');
        $hidden->update(['sku' => 'TEA-1', 'stock_qty' => 1]);
        app(WithdrawListingAction::class)->handle($hidden, true, 'Wrong photos on this listing.', $this->marketplaceAdmin);

        $path = tempnam(sys_get_temp_dir(), 'stock').'.xlsx';
        app(TextSheet::class)->write($path, [
            self::HEADER,
            ['SH-RED', 'Cotton shirt', 'Red', '2', '6'],
            ['NO-SUCH', 'Ghost', '', '', '4'],
            ['RIVAL-1', 'Rival pack', '', '4', '0'],
            ['RICE-1', 'Rice', '', '10', 'abc'],
            ['TEA-1', 'Hidden tea', '', '1', '9'],
            ['SH-BLUE', 'Cotton shirt', 'Blue', '3', ''],
        ], 'xlsx', 'Stock');
        $board = $this->upload('stock.xlsx', (string) file_get_contents($path));
        @unlink($path);

        $this->assertSame('1 updated, 4 not updated.', $board->get('importSummary'));
        $this->assertSame([6, 3], $this->shirt->variants()->pluck('stock_qty')->all());
        $this->assertSame([4, 10, 1], [$rival->refresh()->stock_qty, $this->rice->refresh()->stock_qty, $hidden->refresh()->stock_qty]);

        $name = (string) $board->get('importErrorFile');
        Storage::disk('local')->assertExists("import-errors/store-{$this->store->id}-stock/{$name}");
        $board->assertSee('Download error file');
        $rows = $this->sheetRows($board->call('downloadImportErrors'), 'xlsx');

        $this->assertSame([...self::HEADER, 'Row', 'Error'], $rows[0]);
        $this->assertSame(['NO-SUCH', 'RIVAL-1', 'RICE-1', 'TEA-1'], array_column(array_slice($rows, 1), 0));
        $this->assertSame([
            'No item in your catalog has this SKU.',
            'No item in your catalog has this SKU.',
            'New qty: The new quantity must be a whole number, such as 25.',
            'Locked by ZooneOne: this item was deactivated, so its stock cannot be changed.',
        ], array_column(array_slice($rows, 1), 6));
    }

    public function test_a_downloaded_file_comes_back_in_every_format_with_and_without_skus(): void
    {
        // A SKU is optional, and a CSV gets an apostrophe before one that starts like a formula.
        $this->rice->update(['sku' => '-RICE']);
        [$red, $blue] = $this->shirt->variants()->get()->all();
        $red->update(['sku' => null]);
        $tea = $this->makePublishedItem('@home tea');
        $tea->update(['stock_qty' => 1]);

        foreach (['csv' => 20, 'xlsx' => 30, 'xls' => 40] as $format => $first) {
            $path = $this->saved(Livewire::actingAs($this->owner)->test(StockBoard::class)->call('downloadStock', $format), $format);
            $book = IOFactory::load($path);
            // Rows 2 to 5: tea, red, blue, rice. Typed as a person does: a number, not text.
            foreach (range(2, 5) as $line) {
                $book->getActiveSheet()->setCellValue("E{$line}", $first + $line);
            }
            IOFactory::createWriter($book, ucfirst($format))->save($path);
            $board = $this->upload("stock.{$format}", (string) file_get_contents($path));
            @unlink($path);

            $this->assertSame('4 updated, 0 not updated.', $board->get('notice')['text'] ?? null, $format);
            $this->assertSame(
                [$first + 2, $first + 3, $first + 4, $first + 5],
                array_map(fn (Item $row): ?int => $row->refresh()->stock_qty, [$tea, $red, $blue, $this->rice]),
                $format,
            );
        }
    }

    public function test_a_row_that_does_not_name_exactly_one_item_is_refused(): void
    {
        $rival = $this->makeRivalItem($this->makeRivalStore('stock-file'));
        $rival->update(['stock_qty' => 4]);
        $teas = [$this->makePublishedItem('Loose tea'), $this->makePublishedItem('Green tea')];
        $teas[1]->update(['name' => 'Loose tea']);
        $honey = $this->makePublishedItem('Honey');
        // Two rows saved before a SKU had to be unique in its store.
        $this->rice->update(['sku' => 'SH-RED']);

        $board = $this->upload('stock.csv', "SKU,Item,Variant/Portion,Current qty,New qty\n"
            ."SH-RED,Rice,,10,99\n"
            .",Loose tea,,,99\n"
            .",Rival pack,,4,99\n"
            .",Cotton shirt,Blue,3,99\n"
            .",Honey,,,7\n"
            .",Honey,,,99\n"
            .",,,,99\n");

        $this->assertSame('1 updated, 6 not updated.', $board->get('importSummary'));
        $this->assertSame([
            'More than one of your items has this SKU. Change its quantity on the Stock & price board.',
            'More than one of your items has this name and no SKU. Change its quantity on the Stock & price board.',
            'No item without a SKU in your catalog has this name and variant.',
            'No item without a SKU in your catalog has this name and variant.',
            'An earlier row of this file already changed this item.',
            'This row has no SKU and no item name, so it cannot be matched.',
        ], array_column($board->get('importErrors'), 'message'));
        $this->assertSame([7, 10, 4], [$honey->refresh()->stock_qty, $this->rice->refresh()->stock_qty, $rival->refresh()->stock_qty]);
        $this->assertSame([2, 3], $this->shirt->variants()->pluck('stock_qty')->all());
        $this->assertSame([null, null], [$teas[0]->refresh()->stock_qty, $teas[1]->refresh()->stock_qty]);
    }

    public function test_the_upload_checks_the_file_like_every_import(): void
    {
        $board = Livewire::actingAs($this->owner)->test(StockBoard::class)->call('openImport')
            ->assertSee('Upload stock')
            ->set('importFile', UploadedFile::fake()->create('stock.pdf', 10, 'application/pdf'))->call('import')
            ->assertHasErrors(['importFile' => 'mimes']);

        $board->set('importFile', UploadedFile::fake()->createWithContent('stock.csv', "SKU,Item\nRICE-1,Rice\n"))->call('import');
        $this->assertSame('The file is missing a "New qty" column.', $board->get('importFailure'));
        $this->assertSame(10, $this->rice->refresh()->stock_qty);
    }

    private function upload(string $name, string $content): Testable
    {
        return Livewire::actingAs($this->owner)->test(StockBoard::class)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent($name, $content))
            ->call('import');
    }

    /** @return list<list<string>> */
    private function sheetRows(Testable $screen, string $format): array
    {
        $path = $this->saved($screen, $format);
        $book = IOFactory::load($path);
        $rows = array_map(fn (array $row): array => array_map(fn ($v): string => (string) $v, $row), $book->getActiveSheet()->toArray(null, false, false));
        $book->disconnectWorksheets();
        @unlink($path);

        return $rows;
    }

    /** The screen's download as a file on disk. */
    private function saved(Testable $screen, string $format): string
    {
        $download = $screen->effects['download'] ?? null;
        $this->assertNotNull($download, 'Nothing was downloaded.');
        $this->assertStringEndsWith('.'.$format, $download['name']);

        $path = tempnam(sys_get_temp_dir(), 'stock').'.'.$format;
        file_put_contents($path, base64_decode($download['content'], true));

        return $path;
    }

    /** @param  array<string, int>  $stock  label => quantity, one variation each */
    private function variable(string $name, array $stock): Item
    {
        $product = $this->makePublishedItem($name);
        $product->update(['product_type' => 'variable']);

        foreach ($stock as $label => $left) {
            $option = new Item([
                'seller_id' => $product->seller_id, 'category_id' => $product->category_id, 'parent_item_id' => $product->id,
                'name' => $name, 'slug' => $product->slug.'-'.strtolower($label), 'unit_label' => $label, 'sku' => 'SH-'.strtoupper($label),
                'price_paise' => 50000 + $left, 'stock_qty' => $left, 'is_in_stock' => true,
            ]);
            $option->forceFill(['status' => $product->status->value])->save();
        }

        app(SyncItemVariantsAction::class)->handle($product);

        return $product->refresh();
    }
}
