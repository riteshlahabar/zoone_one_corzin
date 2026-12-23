<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\SetStockQuantityAction;
use App\Models\Item;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * The quantity box on each row of the Stock & price board (one per variation
 * of a product that has them): its own Save, and "Save all changes" for every
 * box the seller changed. A box that fails keeps what was typed and says why
 * under it; the others are saved.
 *
 * Ids arrive from the browser. SetStockQuantityAction looks each one up
 * within the open store only, so another store's row is refused.
 */
trait SetsStockQuantities
{
    /** One row's Save button. */
    public function saveQuantity(int $id, mixed $quantity): void
    {
        $this->notice = null;
        $row = $this->writeQuantity($id, $quantity);

        if ($row === null) {
            $this->dispatch('crud-focus-invalid', field: "qty.{$id}");

            return;
        }

        session()->flash('success', (int) $row->stock_qty > 0
            ? "\"{$this->stockRowName($row)}\" now has {$row->stock_qty} in stock."
            : "\"{$this->stockRowName($row)}\" is now out of stock (0 left).");
        $this->showFlashOnTable();
    }

    /**
     * "Save all changes": the boxes whose value differs from the saved one, in
     * the order they stand on the page.
     *
     * @param  list<array{id?: mixed, qty?: mixed}>  $changes
     */
    public function saveQuantities(array $changes): void
    {
        $this->notice = null;
        $saved = 0;
        $failed = [];

        foreach ($changes as $change) {
            if (! is_array($change) || ! is_numeric($change['id'] ?? null)) {
                continue;
            }

            $id = (int) $change['id'];
            $this->writeQuantity($id, $change['qty'] ?? null) === null ? $failed[] = $id : $saved++;
        }

        if ($failed !== []) {
            session()->flash('error', "{$saved} saved, ".count($failed).' not saved. Fix the quantities marked in red.');
            $this->dispatch('crud-focus-invalid', field: "qty.{$failed[0]}");
        } else {
            session()->flash($saved > 0 ? 'success' : 'info', $saved > 0
                ? $saved.' '.str('quantity')->plural($saved).' saved.'
                : 'No quantity was changed.');
        }

        $this->showFlashOnTable();
    }

    /** The saved row, or null with the reason on its own box. */
    private function writeQuantity(int $id, mixed $quantity): ?Item
    {
        $field = "qty.{$id}";
        $this->resetErrorBag($field);
        $value = is_scalar($quantity) ? trim((string) $quantity) : '';

        $validator = Validator::make(
            ['qty' => $value],
            ['qty' => ['required', 'integer', 'min:0', 'max:'.SetStockQuantityAction::MAX]],
            [
                'qty.required' => 'Enter how many you have in stock. Enter 0 if none.',
                'qty.integer' => 'The stock quantity must be a whole number, such as 25.',
                'qty.min' => 'The stock quantity cannot be negative.',
                'qty.max' => 'The stock quantity cannot exceed '.number_format(SetStockQuantityAction::MAX).'.',
            ],
        );

        if ($validator->fails()) {
            $this->addError($field, (string) $validator->errors()->first('qty'));

            return null;
        }

        try {
            return app(SetStockQuantityAction::class)->handle($this->storeId(), $id, (int) $value);
        } catch (InvalidArgumentException $e) {
            $this->addError($field, $e->getMessage());

            return null;
        }
    }

    /** "Cotton shirt (Red / M)" for a variation, the name alone for a product's own row. */
    private function stockRowName(Item $row): string
    {
        return $row->parent_item_id === null ? (string) $row->name : "{$row->name} ({$row->unit_label})";
    }
}
