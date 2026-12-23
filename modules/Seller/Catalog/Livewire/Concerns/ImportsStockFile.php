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
use App\Support\CsvCell;
use App\Support\IstDate;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The stock file of the Stock & price board: "Download stock" gives every row
 * that carries stock (the board's search and filters apply, as on Export),
 * the seller types a New qty where it changed, and "Upload stock" reads it
 * back. Only quantities change, within the open store. A row is matched by
 * its SKU; a SKU is optional, so a row without one is matched by its item
 * name and variant, as the download wrote them.
 *
 * The upload is the kit's row-by-row import: each good row is saved, a bad
 * one (unknown, another store's, a bad number, a withdrawn item) goes into
 * the error file. A row with a blank New qty is skipped.
 */
trait ImportsStockFile
{
    use WithRowByRowImport {
        writeImport as private writeEachRow;
    }

    private const STOCK_FILE_HEADER = ['SKU', 'Item', 'Variant/Portion', 'Current qty', 'New qty'];

    /** @var array<int, true> What this upload has set, by item id: a file names each once. */
    private array $stockRowsSet = [];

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
            'sku' => ['required_without:item', 'nullable', 'string', 'max:60'],
            'item' => ['nullable', 'string', 'max:150'],
            'variant_portion' => ['nullable', 'string', 'max:40'],
            'new_qty' => ['required', 'integer', 'min:0', 'max:'.SetStockQuantityAction::MAX],
        ];
    }

    protected function importMessages(): array
    {
        return [
            'sku.required_without' => 'This row has no SKU and no item name, so it cannot be matched.',
            'sku.max' => 'A SKU is at most 60 characters.',
            'item.max' => 'An item name is at most 150 characters.',
            'variant_portion.max' => 'A variant is at most 40 characters.',
            'new_qty.integer' => 'The new quantity must be a whole number, such as 25.',
            'new_qty.min' => 'The new quantity cannot be negative.',
            'new_qty.max' => 'The new quantity cannot exceed '.number_format(SetStockQuantityAction::MAX).'.',
        ];
    }

    /** A row with a blank New qty is left as it is: neither updated nor an error. */
    protected function writeImport(ImportSheet $sheet): void
    {
        $filled = array_filter(
            $sheet->rows,
            fn (array $row): bool => trim((string) ($row['values']['new_qty'] ?? '')) !== '',
        );

        // The CSV download puts an apostrophe before a SKU or name such as "@home".
        $this->writeEachRow(new ImportSheet($sheet->header, array_values(array_map(
            fn (array $row): array => [...$row, 'values' => array_map(CsvCell::raw(...), $row['values'])],
            $filled,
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
            $id = (int) $this->matchedStockRow($row)->id;

            if (isset($this->stockRowsSet[$id])) {
                throw new InvalidArgumentException('An earlier row of this file already changed this item.');
            }

            app(SetStockQuantityAction::class)->handle($this->storeId(), $id, (int) $row['new_qty']);
            $this->stockRowsSet[$id] = true;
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

    /**
     * The one item of this store the file's row names. Another store's finds
     * nothing, the same as an unknown one.
     *
     * @param  array<string, mixed>  $row
     */
    private function matchedStockRow(array $row): Item
    {
        $stockRows = app(StockRowRepositoryContract::class);
        $sku = trim((string) ($row['sku'] ?? ''));

        if ($sku !== '') {
            return $this->onlyOne(
                $stockRows->withSku($sku, $this->storeId()),
                none: 'No item in your catalog has this SKU.',
                several: 'More than one of your items has this SKU.',
            );
        }

        $variant = mb_strtolower(trim((string) ($row['variant_portion'] ?? '')));

        return $this->onlyOne(
            $stockRows->withoutSku((string) $row['item'], $this->storeId())
                ->filter(fn (Item $found): bool => mb_strtolower(trim($this->variantText($found))) === $variant),
            none: 'No item without a SKU in your catalog has this name and variant.',
            several: 'More than one of your items has this name and no SKU.',
        );
    }

    /**
     * Two that fit are refused: a guess would change the wrong item.
     *
     * @param  Collection<int, Item>  $found
     */
    private function onlyOne(Collection $found, string $none, string $several): Item
    {
        return match ($found->count()) {
            0 => throw new InvalidArgumentException($none),
            1 => $found->first(),
            default => throw new InvalidArgumentException($several.' Change its quantity on the Stock & price board.'),
        };
    }

    /** @return list<string> */
    private function stockFileRow(Item $row): array
    {
        return [(string) $row->sku, (string) $row->name, $this->variantText($row), $row->stock_qty === null ? '' : (string) $row->stock_qty, ''];
    }

    /** The Variant/Portion cell: a product's own row is named only beside its variations. */
    private function variantText(Item $row): string
    {
        return $row->parent_item_id !== null || $row->variants_count > 0 ? (string) $row->unit_label : '';
    }
}
