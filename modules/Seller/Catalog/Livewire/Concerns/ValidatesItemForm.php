<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\DisplayMode;
use App\Livewire\Crud\Config\Field;
use App\Support\SpecificationList;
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
            'form.category_id' => [
                'required',
                // Scoped to the store's own vertical, so a category id posted
                // from outside the listed options is refused rather than hidden.
                Rule::exists('categories', 'id')
                    ->where('super_category_id', (int) $this->store()->super_category_id),
            ],
            'form.name' => ['required', 'string', 'max:150'],
            'form.unit_label' => ['required', 'string', 'max:40'],
            'form.price_rupees' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'form.sku' => ['nullable', 'string', 'max:60'],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.specifications' => ['nullable', 'string', 'max:5000', $this->specificationRule()],
            'form.return_policy' => ['nullable', 'string', 'max:500'],
            'form.is_in_stock' => ['boolean'],
            'form.gst_rate_id' => ['nullable', Rule::exists('gst_rates', 'id')->where('is_active', true)],
            ...($this->countsStock()
                ? ['form.stock_qty' => ['required', 'integer', 'min:0', 'max:'.self::MAX_STOCK]]
                : []),
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.category_id.required' => 'Choose the category this item belongs in.',
            'form.category_id.exists' => 'That category is not one your store can list under.',
            'form.name.required' => 'Enter the name customers will see.',
            'form.name.max' => 'The item name cannot exceed 150 characters.',
            'form.unit_label.required' => 'Enter what one of these is, such as 1 kg or 1 plate.',
            'form.price_rupees.required' => 'Enter the price in rupees.',
            'form.price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'form.price_rupees.min' => 'A price cannot be negative.',
            'form.price_rupees.max' => 'That price is beyond what the price column can hold.',
            'form.description.max' => 'Keep the description under 2000 characters.',
            'form.specifications.max' => 'Keep the specifications under 5000 characters.',
            'form.return_policy.max' => 'Keep the return policy under 500 characters.',
            'form.gst_rate_id.exists' => 'Choose one of the listed GST rates.',
            'form.stock_qty.required' => 'Enter how many you have in stock. Enter 0 if none.',
            'form.stock_qty.integer' => 'The stock quantity must be a whole number, such as 25.',
            'form.stock_qty.min' => 'The stock quantity cannot be negative.',
            'form.stock_qty.max' => 'The stock quantity cannot exceed '.number_format(self::MAX_STOCK).'.',
        ];
    }

    /** @return list<Field> */
    private function stockFields(): array
    {
        $inStock = Field::checkbox('is_in_stock', 'In stock')
            ->hint('Switch off to pause selling without changing the quantity.');

        if (! $this->countsStock()) {
            return [$inStock];
        }

        return [
            Field::number('stock_qty', 'Stock quantity')->required()->width(4)
                ->placeholder('0')
                ->hint('How many you have. Goes down with each order; at 0 the item stops selling.'),
            $inStock->width(8),
        ];
    }

    /** @return list<Field> */
    private function productPageFields(): array
    {
        return [
            Field::textarea('description', 'Description')->width(6)->rows(6)
                ->placeholder('Fresh, crisp capsicum picked this morning from farms near Nashik.')
                ->hint('Optional, but items with a description sell better.'),
            Field::textarea('specifications', 'Specifications')->width(6)->rows(6)
                ->placeholder("Brand: Farm Fresh\nWeight: 500 g\nOrigin: Nashik")
                ->hint('One per line as "Label: Value".'),
            Field::textarea('return_policy', 'Return policy for this item')->width(6)->rows(3)
                ->placeholder('Not returnable — perishable')
                ->hint('Optional. Left blank, your store return policy (My Store → Profile) is shown.'),
        ];
    }

    /** Products are counted; a Services store's offerings are not. */
    private function countsStock(): bool
    {
        return $this->store()->superCategory?->display_mode !== DisplayMode::Service;
    }

    private function specificationRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $problem = SpecificationList::problem((string) $value);

            if ($problem !== null) {
                $fail($problem);
            }
        };
    }
}
