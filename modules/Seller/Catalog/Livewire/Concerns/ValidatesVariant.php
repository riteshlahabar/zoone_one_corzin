<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Models\Item;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Rules\ProcessablePicture;

/** The Variations card's rules, with one message per field and rule. */
trait ValidatesVariant
{
    private const MAX_RUPEES = 42949672;

    private const IMAGE_MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    /** @return array<string, mixed> */
    private function rules(Item $product): array
    {
        $rules = [
            'variant.compare_at_rupees' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'variant.price_rupees' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'variant.is_in_stock' => ['boolean'],
            // A food portion is available or not: no stock count, no SKU (decision #51).
            ...($product->businessType() === BusinessType::Food ? [
                'variant.stock_qty' => ['prohibited'],
                'variant.sku' => ['prohibited'],
            ] : [
                'variant.stock_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
                'variant.sku' => ['nullable', 'string', 'max:60'],
            ]),
        ];

        if (! $product->isVariable()) {
            return [...$rules, 'variant.label' => ['required', 'string', 'max:40']];
        }

        foreach ($this->variationAttributes($product) as $attribute) {
            $rules["variant.options.{$attribute->id}"] = ['required', 'in:'.$attribute->options->pluck('id')->implode(',')];
        }

        return [...$rules, 'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.self::IMAGE_MAX_KILOBYTES, new ProcessablePicture(PicturePurpose::ItemPhoto)]];
    }

    /** @return array<string, string> */
    private function messages(Item $product): array
    {
        $messages = [
            'variant.label.required' => 'Enter the size or pack, such as 500 g or Pack of 6.',
            'variant.label.max' => 'Keep the option name under 40 characters.',
            'variant.compare_at_rupees.numeric' => 'The original price must be a number.',
            'variant.price_rupees.required' => 'Enter the selling price of this variation.',
            'variant.price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'variant.price_rupees.min' => 'A price cannot be negative.',
            'variant.stock_qty.required' => 'Enter how many of this variation you have. Enter 0 if none.',
            'variant.stock_qty.integer' => 'The stock quantity must be a whole number.',
            'variant.stock_qty.min' => 'The stock quantity cannot be negative.',
            'variant.sku.max' => 'Keep the SKU under 60 characters.',
            'variant.sku.prohibited' => 'A food portion has no SKU.',
            'variant.stock_qty.prohibited' => 'A food portion has no stock count.',
            'image.mimes' => 'The variation image must be a JPG, PNG or WEBP image.',
            'image.mimetypes' => 'The variation image must be a JPG, PNG or WEBP image.',
            'image.max' => 'The variation image must be 10 MB or smaller.',
            'image.file' => 'The variation image must be a JPG, PNG or WEBP image.',
        ];

        foreach ($this->variationAttributes($product) as $attribute) {
            $messages["variant.options.{$attribute->id}.required"] = "Choose the {$attribute->name}.";
            $messages["variant.options.{$attribute->id}.in"] = "Choose one of the listed {$attribute->name} options.";
        }

        return $messages;
    }
}
