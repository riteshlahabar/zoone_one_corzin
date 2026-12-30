<?php

declare(strict_types=1);

namespace Modules\Seller\Trader\Livewire\Concerns;

use App\Actions\Trader\Data\TraderProductData;
use App\Actions\Trader\SaveTraderProductAction;
use App\Enums\ProduceGrade;
use App\Enums\TradeStock;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Trader\TraderProductRules;
use Throwable;

/**
 * The trader's products file, one row for each, as the export writes it. A
 * row whose product, size or variety, and grade are already in the list
 * updates that one and keeps its photo; photos are added on the form.
 */
trait ImportsTraderProducts
{
    use WithCrudImport;

    /** What the export writes for an empty value. */
    private const EMPTY = '—';

    private function withImport(TableConfig $config): TableConfig
    {
        return $config
            ->importable(['product', 'size_or_variety', 'grade', 'price_from', 'price_to', 'price_unit', 'stock', 'is_active'], optional: ['is_active'])
            ->importSample(
                ['product' => 'Red Onion', 'size_or_variety' => 'Medium size', 'grade' => 'Standard', 'price_from' => '1200', 'price_to' => '1600', 'price_unit' => 'quintal', 'stock' => 'Available', 'is_active' => 'Yes'],
                ['product' => 'Potato', 'size_or_variety' => '', 'grade' => 'Premium', 'price_from' => '', 'price_to' => '', 'price_unit' => '', 'stock' => 'Ask for stock', 'is_active' => 'Yes'],
            )
            ->importNotes([
                'product' => 'A product with the same size or variety and grade already in your list is updated.',
                'grade' => 'Premium or Standard.',
                'price_from' => 'In rupees. Leave it blank for "Ask for price".',
                'price_to' => 'Leave it blank for one price.',
                'price_unit' => 'kg or quintal. Leave it blank for "Ask for price".',
                'stock' => 'Available or Ask for stock.',
                'is_active' => 'Yes or No. Blank keeps it as it is; a new product is active.',
            ]);
    }

    protected function importRules(): array
    {
        $rules = TraderProductRules::rules();
        // Without a price from, the row is "Ask for price" and the rest of the price is not read.
        $noPrice = 'exclude_if:price_from,,'.self::EMPTY;

        return [
            'product' => $rules['name'],
            'size_or_variety' => $rules['size_variety'],
            'grade' => ['required', 'in:'.self::bothWays(ProduceGrade::options())],
            'price_from' => ['exclude_if:price_from,'.self::EMPTY, 'bail', 'nullable', ...array_slice($rules['price_from'], 3)],
            'price_to' => [$noPrice, 'exclude_if:price_to,'.self::EMPTY, ...array_slice($rules['price_to'], 1)],
            'price_unit' => [$noPrice, ...array_slice($rules['price_unit'], 1)],
            'stock' => ['required', 'in:'.self::bothWays(TradeStock::options())],
            'is_active' => ['nullable', 'in:0,1,yes,no,Yes,No,YES,NO'],
        ];
    }

    protected function importMessages(): array
    {
        $messages = TraderProductRules::messages();

        foreach (['name' => 'product', 'size_variety' => 'size_or_variety'] as $key => $column) {
            foreach ($messages as $rule => $text) {
                if (str_starts_with($rule, $key.'.')) {
                    $messages[$column.substr($rule, strlen($key))] = $text;
                }
            }
        }

        return [...$messages, 'is_active.in' => 'Active must be Yes or No.'];
    }

    protected function persistImportRows(array $rows): int
    {
        $save = app(SaveTraderProductAction::class);
        $products = app(TraderProductRepositoryContract::class);
        $owner = $this->owner();

        foreach ($rows as $index => $row) {
            try {
                $data = $this->importedProduct($row);
                $save->handle($owner, $data, $products->findSame($owner, $data->name, $data->sizeVariety, $data->grade)?->id);
            } catch (Throwable $e) {
                throw ImportRefusal::atRow($index, $e);
            }
        }

        return count($rows);
    }

    /** @param  array<string, mixed>  $row */
    private function importedProduct(array $row): TraderProductData
    {
        $cell = function (string $column) use ($row): string {
            $value = trim((string) ($row[$column] ?? ''));

            return $value === self::EMPTY ? '' : $value;
        };
        $active = strtolower($cell('is_active'));

        return TraderProductData::fromForm([
            'name' => $cell('product'),
            'size_variety' => $cell('size_or_variety'),
            'grade' => self::valueOf(ProduceGrade::options(), $cell('grade')),
            'ask_price' => $cell('price_from') === '',
            'price_from' => $cell('price_from'),
            'price_to' => $cell('price_to'),
            'price_unit' => $cell('price_unit'),
            'stock' => self::valueOf(TradeStock::options(), $cell('stock')),
            'is_active' => $active === '' ? null : in_array($active, ['1', 'yes'], true),
        ]);
    }

    /** The export writes the words, so both the word and the stored value are read. */
    private static function bothWays(array $options): string
    {
        return implode(',', [...array_keys($options), ...array_values($options)]);
    }

    private static function valueOf(array $options, string $typed): string
    {
        $word = array_search($typed, $options, true);

        return $word === false ? $typed : (string) $word;
    }
}
