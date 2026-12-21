<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Livewire\Crud\Config\Field;
use App\Models\Item;
use App\Support\SellingUnits\UnitChoices;
use App\Support\SellingUnits\UnitOfSale;
use App\Support\SellingUnits\UnitQuantity;
use Closure;

/**
 * What one sale is: a quantity and one of the units admin offers this kind of
 * store ("500" and "Gram (g)"). An item from before units came from a list
 * may leave both empty and keeps its text, so a new price never waits on it.
 */
trait PicksSellingUnit
{
    /** @var array<int, list<Item>> by item id, for this request only: mount() reads the fields before and after it knows the item */
    private array $unitItems = [];

    /** @return list<Field> */
    private function unitFields(): array
    {
        $food = $this->foodForm();
        $optional = $this->olderUnitText() !== null;

        return [
            ...($optional ? [
                Field::view('unit_note', $food ? 'Portion now' : 'Selling unit now', 'seller-catalog::unit-note')->fullWidth(),
            ] : []),
            Field::number('unit_quantity', $food ? 'Portion quantity' : 'Quantity')->required(! $optional)->width(3)
                ->step('0.001')->placeholder($food ? '1' : '500')
                ->hint($food ? 'How much one portion is: 1 for 1 plate.' : 'How much one of these is: 500 for 500 g.'),
            Field::select('selling_unit_id', $food ? 'Portion unit' : 'Unit', app(UnitChoices::class)->options($this->unitType(), $this->unitItems()))
                ->required(! $optional)->width(3)
                ->placeholder('Choose…')
                ->hint('Not in the list? Ask ZooneOne to add it.'),
        ];
    }

    /** The text to keep when both fields stay empty, or null when they must be filled. */
    public function olderUnitText(): ?string
    {
        return $this->olderUnitTextOf($this->unitItems());
    }

    /** @return array<string, mixed> */
    private function unitRules(): array
    {
        $blank = fn (string $key): bool => blank($this->form[$key] ?? null);
        $keeps = $this->olderUnitText() !== null && $blank('unit_quantity') && $blank('selling_unit_id');
        $presence = $keeps ? 'nullable' : 'required';

        return [
            'form.unit_quantity' => ['bail', $presence, function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_scalar($value) || UnitQuantity::parse((string) $value) === null) {
                    $fail('Enter a number above 0 and up to 99999.999, with at most 3 decimals, such as 500 or 1.5.');
                }
            }],
            'form.selling_unit_id' => ['bail', $presence, function (string $attribute, mixed $value, Closure $fail): void {
                if (app(UnitChoices::class)->find($this->unitType(), $value, $this->unitItems()) === null) {
                    $fail('Choose one of the listed units.');
                }
            }],
        ];
    }

    /** @return array<string, string> */
    private function unitMessages(): array
    {
        return [
            'form.unit_quantity.required' => $this->foodForm()
                ? 'Enter how much one portion is, such as 1 for 1 plate.'
                : 'Enter how much one of these is, such as 500 for 500 g.',
            'form.selling_unit_id.required' => $this->foodForm()
                ? 'Choose the unit of the portion, such as plate.'
                : 'Choose the unit, such as kg.',
        ];
    }

    /** @return array{unit_quantity: string, selling_unit_id: string} */
    private function unitValuesFrom(Item $item): array
    {
        return [
            'unit_quantity' => (string) $item->unit_quantity,
            'selling_unit_id' => (string) $item->selling_unit_id,
        ];
    }

    /**
     * The three columns to save. $item is the row this save holds, read again
     * here, since it may have changed after the page was opened.
     *
     * @return array{unit_label: string, unit_quantity: ?string, selling_unit_id: ?int}
     */
    private function unitInput(?Item $item): array
    {
        if ($this->variableForm()) {
            return UnitOfSale::text('')->toInput();
        }

        $known = $item === null ? [] : [$this->asProposed($item), $item];
        $unit = app(UnitChoices::class)->find($this->unitType(), $this->form['selling_unit_id'] ?? null, $known);
        $quantity = UnitQuantity::parse((string) ($this->form['unit_quantity'] ?? ''));

        return ($unit === null || $quantity === null
            ? UnitOfSale::text((string) $this->olderUnitTextOf($known))
            : UnitOfSale::of($quantity, $unit, $known))->toInput();
    }

    /** @param  list<Item>  $known  the item with its waiting change, then as customers see it */
    private function olderUnitTextOf(array $known): ?string
    {
        foreach ($known as $item) {
            // A Variable product has no text of its own: the version before it may.
            if (! $item->isVariable()) {
                return $item->olderUnitText();
            }
        }

        return null;
    }

    /** @return list<Item> */
    private function unitItems(): array
    {
        return $this->unitItems[(int) $this->itemId] ??= ($item = $this->editedItem()) === null
            ? []
            : [$this->asProposed($item), $item];
    }

    private function unitType(): BusinessType
    {
        return $this->foodForm() ? BusinessType::Food : BusinessType::Product;
    }
}
