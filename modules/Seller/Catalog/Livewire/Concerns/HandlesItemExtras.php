<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\FoodType;
use App\Livewire\Crud\Config\Field;
use App\Models\CartLine;
use App\Models\Item;
use App\Support\Money;
use App\Support\TagList;
use Closure;
use Illuminate\Validation\Rule;

/**
 * The item form's extra fields — HSN/SAC, purchase price, max per order,
 * food type and search tags — with their rules, messages and load values.
 *
 * Food type is offered only when the store's super-category has
 * uses_food_type on: a flag admin edits, never a slug test.
 */
trait HandlesItemExtras
{
    /** @return list<Field> */
    private function extraPriceFields(): array
    {
        return [
            Field::money('purchase_rupees', 'Purchase (cost) price')->width(4)
                ->hint('Optional. Only you see this — never shown to customers.'),
            Field::number('max_per_order', 'Max per order')->width(4)
                ->placeholder('No limit')
                ->hint('Optional. The most one customer can buy in one order.'),
            Field::text('hsn_code', 'HSN/SAC code')->width(4)
                ->placeholder('0402')
                ->hint('Optional. 4 to 8 digits; printed on the GST invoice.'),
            Field::view('cost_note', 'Margin', 'seller-catalog::cost-note')->width(12),
        ];
    }

    /** @return list<Field> */
    private function foodTypeFields(): array
    {
        if (! $this->usesFoodType()) {
            return [];
        }

        return [
            Field::select('food_type', 'Food type', FoodType::options())->required()->width(4)
                ->placeholder('Choose…')
                ->hint('Shown as the veg / non-veg dot on the storefront.'),
        ];
    }

    private function tagsField(): Field
    {
        return Field::text('tags', 'Search tags')->width(6)
            ->placeholder('capsicum, shimla mirch, vegetables')
            ->hint('Optional. Comma-separated words customers may search for.');
    }

    /** @return array<string, mixed> */
    private function extraRules(): array
    {
        return [
            'form.purchase_rupees' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'form.max_per_order' => ['nullable', 'integer', 'min:1', 'max:'.CartLine::MAX_QUANTITY],
            'form.hsn_code' => ['nullable', 'regex:/^\d{4,8}$/'],
            'form.tags' => ['nullable', 'string', 'max:1000', $this->tagRule()],
            ...($this->usesFoodType()
                ? ['form.food_type' => ['required', Rule::in(FoodType::values())]]
                : []),
        ];
    }

    /** @return array<string, string> */
    private function extraMessages(): array
    {
        return [
            'form.purchase_rupees.numeric' => 'The purchase price must be a number, such as 180 or 180.50.',
            'form.purchase_rupees.min' => 'A purchase price cannot be negative.',
            'form.purchase_rupees.max' => 'That purchase price is beyond what the column can hold.',
            'form.max_per_order.integer' => 'Max per order must be a whole number, such as 5.',
            'form.max_per_order.min' => 'Max per order must be at least 1, or left blank for no limit.',
            'form.max_per_order.max' => 'Max per order cannot exceed '.CartLine::MAX_QUANTITY.'.',
            'form.hsn_code.regex' => 'The HSN/SAC code must be 4 to 8 digits, such as 0402 or 99843100.',
            'form.tags.max' => 'Keep the tags under 1000 characters.',
            'form.food_type.required' => 'Choose whether this item is veg, non-veg or egg.',
            'form.food_type.in' => 'Choose one of the listed food types.',
        ];
    }

    /** @return array<string, string> */
    private function extraValuesFrom(?Item $item): array
    {
        return [
            'purchase_rupees' => $item?->purchase_price_paise === null
                ? '' : Money::fromPaise((int) $item->purchase_price_paise)->toRupees(),
            'max_per_order' => $item?->max_per_order === null ? '' : (string) $item->max_per_order,
            'hsn_code' => (string) ($item?->hsn_code ?? ''),
            'tags' => str_replace(',', ', ', (string) ($item?->tags ?? '')),
            ...($this->usesFoodType() ? ['food_type' => $item?->food_type?->value ?? ''] : []),
        ];
    }

    /**
     * The form's own figures, compared as paise. A warning, never a block:
     * selling below cost is a seller's call (a clearance, a loss leader).
     */
    public function sellsBelowCost(): bool
    {
        $cost = trim((string) ($this->form['purchase_rupees'] ?? ''));
        $price = trim((string) ($this->form['price_rupees'] ?? ''));

        if (! is_numeric($cost) || ! is_numeric($price)) {
            return false;
        }

        return Money::fromRupees($cost)->toPaise() > Money::fromRupees($price)->toPaise();
    }

    private function usesFoodType(): bool
    {
        return (bool) $this->store()->superCategory?->uses_food_type;
    }

    private function tagRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $problem = TagList::problem((string) $value);

            if ($problem !== null) {
                $fail($problem);
            }
        };
    }
}
