<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\ProductType;
use App\Livewire\Crud\Config\Field;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\SpecificationText;
use Closure;
use Illuminate\Validation\Rule;

/**
 * The seller item form's field rules and messages, kept apart from the
 * screen's load/save flow so neither file has two reasons to change.
 */
trait ValidatesItemForm
{
    /** Paise are an unsignedInteger, so a larger rupee amount cannot be stored. */
    private const MAX_RUPEES = 42949672;

    private const MAX_STOCK = 1000000;

    protected function rules(): array
    {
        return [
            ...$this->kindRules(),
            // Only subcategories of the store's own category (PicksSubcategory).
            ...$this->subcategoryRules(),
            'form.name' => ['required', 'string', 'max:150'],
            'form.short_description' => ['nullable', 'string', 'max:255'],
            'form.product_type' => ['required', Rule::enum(ProductType::class)],
            ...($this->variableForm() ? [] : $this->simplePriceRules()),
            // Decisions #51 and #58: a food item has no SKU or stock count.
            ...($this->foodForm() ? ['form.sku' => ['prohibited'], 'form.stock_qty' => ['prohibited']] : []),
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.specifications' => ['bail', 'nullable', 'string', 'max:'.SpecificationText::MAX_HTML, $this->specificationRule()],
            'form.return_policy' => ['nullable', 'string', 'max:500'],
            'form.is_in_stock' => ['boolean'],
            'form.gst_rate_id' => ['nullable', Rule::exists('gst_rates', 'id')->where('is_active', true)],
            'form.prep_minutes' => $this->foodForm() ? ['nullable', 'integer', 'min:1', 'max:240'] : ['prohibited'],
            ...$this->extraRules(),
            ...$this->attributeRules(),
            ...$this->photoRules(),
            ...$this->newVariantRules(),
        ];
    }

    protected function validationMessages(): array
    {
        return [
            ...$this->kindMessages(),
            ...$this->subcategoryMessages(),
            'form.name.required' => 'Enter the name customers will see.',
            'form.name.max' => 'The item name cannot exceed 150 characters.',
            'form.unit_label.required' => 'Enter what one of these is, such as 1 kg or 1 plate.',
            'form.price_rupees.required' => 'Enter the price in rupees.',
            'form.price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'form.price_rupees.min' => 'A price cannot be negative.',
            'form.price_rupees.max' => 'That price is too high.',
            'form.description.max' => 'Keep the description under 2000 characters.',
            'form.specifications.max' => 'There is too much text and formatting here. Shorten it or remove some formatting.',
            'form.return_policy.max' => 'Keep the return policy under 500 characters.',
            'form.gst_rate_id.exists' => 'Choose one of the listed GST rates.',
            'form.stock_qty.required' => 'Enter how many you have in stock. Enter 0 if none.',
            'form.stock_qty.integer' => 'The stock quantity must be a whole number, such as 25.',
            'form.stock_qty.min' => 'The stock quantity cannot be negative.',
            'form.stock_qty.max' => 'The stock quantity cannot exceed '.number_format(self::MAX_STOCK).'.',
            ...$this->extraMessages(),
            ...$this->photoMessages(),
            ...$this->newVariantMessages(),
            ...$this->attributeMessages(),
            'form.short_description.max' => 'Keep the short description under 255 characters.',
            'form.product_type.required' => 'Choose simple or variable.',
            'form.compare_at_rupees.numeric' => 'The original price must be a number, such as 299.',
            'form.compare_at_rupees.min' => 'A price cannot be negative.',
            'form.sku.max' => 'Keep the SKU under 60 characters.',
            'form.sku.prohibited' => 'A food item has no SKU.',
            'form.stock_qty.prohibited' => 'A food item has no stock count: mark it available or unavailable.',
            'form.prep_minutes.integer' => 'Enter the preparation time in whole minutes, such as 20.',
            'form.prep_minutes.min' => 'The preparation time must be at least 1 minute.',
            'form.prep_minutes.max' => 'The preparation time cannot exceed 240 minutes.',
            'form.prep_minutes.prohibited' => 'Only a food item has a preparation time.',
        ];
    }

    /** @return list<Field> */
    /**
     * A Simple product's own price, stock and SKU. The selling price may not
     * be above the original price; the SKU is unique in the store (decision 9).
     *
     * @return array<string, mixed>
     */
    private function simplePriceRules(): array
    {
        return [
            'form.unit_label' => ['required', 'string', 'max:40'],
            'form.compare_at_rupees' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'form.price_rupees' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES,
                function (string $attribute, mixed $value, Closure $fail): void {
                    $original = trim((string) ($this->form['compare_at_rupees'] ?? ''));
                    if ($original !== '' && is_numeric($original) && is_numeric($value) && (float) $value > (float) $original) {
                        $fail('The selling price cannot be more than the original price.');
                    }
                }],
            'form.sku' => ['nullable', 'string', 'max:60', function (string $attribute, mixed $value, Closure $fail): void {
                $sku = trim((string) $value);
                if ($sku !== '' && app(ItemRepositoryContract::class)->skuTaken($sku, (int) $this->store()->id, $this->itemId)) {
                    $fail('Another product or variation of your store already uses this SKU.');
                }
            }],
            'form.stock_qty' => ['required', 'integer', 'min:0', 'max:'.self::MAX_STOCK],
        ];
    }

    private function stockFields(): array
    {
        if ($this->foodForm()) {
            return [
                Field::checkbox('is_in_stock', 'Available')->width(4)
                    ->hint('Switch off when you cannot serve it, such as when sold out for the day.'),
                $this->prepField(),
            ];
        }

        $inStock = Field::checkbox('is_in_stock', 'In stock')
            ->hint('Switch off to pause selling without changing the quantity.');

        return [
            Field::number('stock_qty', 'Stock quantity')->required()->width(4)
                ->placeholder('0')
                ->hint('How many you have. Goes down with each order; at 0 the item stops selling.'),
            $inStock->width(8),
        ];
    }

    private function prepField(): Field
    {
        return Field::number('prep_minutes', 'Preparation time (minutes)')->width(4)
            ->placeholder('20')
            ->hint('Optional. Left blank, your store preparation time is used.');
    }

    /** @return list<Field> */
    private function productPageFields(): array
    {
        $food = $this->foodForm();

        return [
            Field::textarea('description', 'Description')->width(6)->rows(6)
                ->placeholder($food
                    ? 'Paneer cubes cooked in a buttery tomato gravy, served with two rotis.'
                    : 'Fresh, crisp capsicum picked this morning from farms near Nashik.')
                ->hint('Optional, but items with a description sell better.'),
            Field::richText('specifications', 'Other specifications')->width(6)->rows(6)
                ->placeholder($food
                    ? "Serves: 1 person\nSpice level: Medium\nContains: Milk, nuts"
                    : "Brand: Farm Fresh\nWeight: 500 g\nOrigin: Nashik")
                ->hint('Optional, besides the specifications above. Type or paste anything; the buttons format it.'),
            Field::textarea('return_policy', 'Return policy for this item')->width(6)->rows(3)
                ->placeholder('Not returnable — perishable')
                ->hint('Optional. Left blank, your store return policy (My Store → Profile) is shown.'),
        ];
    }

    private function specificationRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (SpecificationText::length((string) $value) > SpecificationText::MAX_TEXT) {
                $fail('Keep the specifications to '.SpecificationText::MAX_TEXT.' characters or fewer.');
            }
        };
    }
}
