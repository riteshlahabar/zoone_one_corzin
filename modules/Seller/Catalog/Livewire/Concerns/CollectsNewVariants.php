<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Models\Item;

/**
 * Other sizes or packs entered on the Add item screen, so a seller does not
 * have to save first and find the Variants card afterwards. Rows are saved
 * through SaveItemVariantAction once the product exists. On Edit the
 * ItemVariants card below the form does this job instead.
 */
trait CollectsNewVariants
{
    private const MAX_NEW_VARIANTS = 10;

    /** @var list<array{label: string, price_rupees: string, stock_qty: string, sku: string}> */
    public array $newVariants = [];

    public function addVariantRow(): void
    {
        if (count($this->newVariants) < self::MAX_NEW_VARIANTS) {
            $this->newVariants[] = ['label' => '', 'price_rupees' => '', 'stock_qty' => '', 'sku' => ''];
        }
    }

    public function removeVariantRow(int $index): void
    {
        unset($this->newVariants[$index]);
        $this->newVariants = array_values($this->newVariants);
        $this->resetValidation();
    }

    /** On Edit: how many variants the product has, for the pointer to its card. */
    public function existingVariantCount(): int
    {
        $product = $this->isEditing() ? $this->ownItem((int) $this->itemId) : null;

        return $product === null ? 0 : $product->variants()->count();
    }

    /** @return array<string, mixed> */
    private function newVariantRules(): array
    {
        if ($this->isEditing()) {
            return [];
        }

        return [
            'newVariants' => ['array', 'max:'.self::MAX_NEW_VARIANTS],
            'newVariants.*.label' => ['required', 'string', 'max:40', 'distinct:ignore_case'],
            'newVariants.*.price_rupees' => ['required', 'numeric', 'min:0', 'max:42949672'],
            'newVariants.*.stock_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'newVariants.*.sku' => ['nullable', 'string', 'max:60'],
        ];
    }

    /** @return array<string, string> */
    private function newVariantMessages(): array
    {
        return [
            'newVariants.*.label.required' => 'Enter the size or pack, such as 500 g or Pack of 6.',
            'newVariants.*.label.max' => 'Keep the option name under 40 characters.',
            'newVariants.*.label.distinct' => 'Two variants have the same name.',
            'newVariants.*.price_rupees.required' => 'Enter the price of this option in rupees.',
            'newVariants.*.price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'newVariants.*.price_rupees.min' => 'A price cannot be negative.',
            'newVariants.*.price_rupees.max' => 'That price is beyond what the price column can hold.',
            'newVariants.*.stock_qty.required' => 'Enter how many of this option you have. Enter 0 if none.',
            'newVariants.*.stock_qty.integer' => 'The stock quantity must be a whole number.',
            'newVariants.*.stock_qty.min' => 'The stock quantity cannot be negative.',
            'newVariants.*.sku.max' => 'Keep the SKU under 60 characters.',
        ];
    }

    private function persistNewVariants(Item $product): void
    {
        if ($this->isEditing()) {
            return;
        }

        foreach ($this->newVariants as $row) {
            app(SaveItemVariantAction::class)->handle($product, VariantData::fromArray([...$row, 'is_in_stock' => true]));
        }

        $this->newVariants = [];
    }
}
