<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\SetStockQuantityAction;
use App\Livewire\Crud\Concerns\WithRowByRowImport;
use App\Livewire\Crud\Import\ImportSheet;
use App\Livewire\Crud\ImportHandler;
use App\Livewire\Crud\TextSheet;
use App\Models\Item;
use App\Repositories\Contracts\StockRowRepositoryContract;
use App\Support\IstDate;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The stock file of the Stock & price board: "Download stock" gives every row
 * that carries stock (the board's search and filters apply, as on Export),
 * the seller types a New qty where it changed, and "Upload stock" reads it
 * back. Only quantities change, matched by SKU within the open store.
 *
 * The upload is the kit's row-by-row import: each good row is saved, a bad
 * one (unknown SKU, another store's SKU, a bad number, a withdrawn item) goes
 * into the error file. A row with a blank New qty is skipped.
 */
trait ImportsStockFile
{
    use WithRowByRowImport {
        writeImport as private writeEachRow;
    }

    private const STOCK_FILE_HEADER = ['SKU', 'Item', 'Variant/Portion', 'Current qty', 'New qty'];

    public function downloadStock(string $format): ?StreamedResponse
    {
        $format = strtolower($format);

        if (! $this->words()->countsStock || ! in_array($format, ImportHandler::EXTENSIONS, true)) {
            return null;
        }

        $rows = [self::STOCK_FILE_HEADER];
        $stockRows = app(StockRowRepositoryContract::class)
            ->ofProducts($this->storeId(), $this->filteredQuery($this->tableConfig()));

        foreach ($stockRows->lazy() as $row) {
            $rows[] = $this->stockFileRow($row);
        }

        // Dashes, not the display format: a filename cannot hold a slash.
        $name = 'my-stock-file-'.IstDate::now()->format('d-m-Y-Hi').'.'.$format;

        return app(TextSheet::class)->download($rows, $format, $name, 'Stock');
    }

    protected function importRules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:60'],
            'new_qty' => ['required', 'integer', 'min:0', 'max:'.SetStockQuantityAction::MAX],
        ];
    }

    protected function importMessages(): array
    {
        return [
            'sku.required' => 'This row has no SKU, so it cannot be matched. Change its quantity on the Stock & price board.',
            'sku.max' => 'A SKU is at most 60 characters.',
            'new_qty.integer' => 'The new quantity must be a whole number, such as 25.',
            'new_qty.min' => 'The new quantity cannot be negative.',
            'new_qty.max' => 'The new quantity cannot exceed '.number_format(SetStockQuantityAction::MAX).'.',
        ];
    }

    /** A row with a blank New qty is left as it is: neither updated nor an error. */
    protected function writeImport(ImportSheet $sheet): void
    {
        $this->writeEachRow(new ImportSheet($sheet->header, array_values(array_filter(
            $sheet->rows,
            fn (array $row): bool => trim((string) ($row['values']['new_qty'] ?? '')) !== '',
        ))));
    }

    /**
     * One row at a time (WithRowByRowImport); throwing refuses only that row.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    protected function persistImportRows(array $rows): int
    {
        foreach ($rows as $row) {
            // Another store's SKU finds nothing here, the same as an unknown one.
            $id = app(StockRowRepositoryContract::class)->idBySku((string) $row['sku'], $this->storeId())
                ?? throw new InvalidArgumentException('No item in your catalog has this SKU.');

            app(SetStockQuantityAction::class)->handle($this->storeId(), $id, (int) $row['new_qty']);
        }

        return count($rows);
    }

    /** Apart from the item import's files: staff with the stock permission open this board. */
    protected function importErrorFolder(): string
    {
        return 'store-'.$this->storeId().'-stock';
    }

    /** One SKU is one row, so a file may name each once. */
    protected function importUniqueColumns(): array
    {
        return ['sku'];
    }

    protected function importedMessage(int $written): string
    {
        return $written === 0 ? 'Nothing to update: no row has a New qty.' : "{$written} updated, 0 not updated.";
    }

    protected function partlyImportedMessage(int $saved, int $failed): string
    {
        return "{$saved} updated, {$failed} not updated.";
    }

    /** @return list<string> */
    private function stockFileRow(Item $row): array
    {
        // A product's own row is named only beside its variations.
        $variant = $row->parent_item_id !== null || $row->variants_count > 0 ? (string) $row->unit_label : '';

        return [(string) $row->sku, (string) $row->name, $variant, $row->stock_qty === null ? '' : (string) $row->stock_qty, ''];
    }
}
