<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Livewire\Crud\Config\Column;
use App\Models\Item;
use App\Support\FieldLabel;
use App\Support\Money;

/**
 * The catalog file's own columns. They are the import's, by its headings and in
 * its plain values (349.00, not ₹349.00; an empty cell, not a dash), so an
 * exported file goes back in through ImportsOwnItems as it is.
 */
trait ExportsOwnItems
{
    /** @var array<int|string, string>|null Read once, and only when a file is written. */
    private ?array $fileSubcategories = null;

    /** @return list<Column> */
    private function fileColumns(): array
    {
        return array_map(
            // Keyed by id, which every row has: a column with no value would write a dash.
            fn (string $column): Column => Column::text('id', FieldLabel::for($column))->exportOnly()
                ->wordedBy(fn (Item $item): string => $this->fileValue($column, $item)),
            $this->itemImportColumns()[0],
        );
    }

    private function fileValue(string $column, Item $item): string
    {
        return match ($column) {
            // Empty for an item listed directly under the store's main category. Else the
            // store's own wording: it names the category too when two may share a subcategory name.
            'subcategory' => $this->inMainCategory($item) ? ''
                : ($this->fileSubcategories ??= $this->categoryOptions())[(int) $item->category_id] ?? (string) $item->category?->name,
            'price_rupees' => Money::fromPaise((int) $item->price_paise)->toDecimal(),
            'purchase_rupees' => $item->purchase_price_paise === null ? '' : Money::fromPaise((int) $item->purchase_price_paise)->toDecimal(),
            'is_in_stock' => $item->is_in_stock ? 'Yes' : 'No',
            'variant_of' => (string) $item->parent?->name,
            'food_type' => (string) $item->food_type?->label(),
            default => (string) $item->getAttribute($column),
        };
    }
}
