<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\ProductType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Repositories\Contracts\GstRateRepositoryContract;

/** The sections and fields of the seller item form, in on-screen order. */
trait BuildsItemFormConfig
{
    protected function formConfig(): FormConfig
    {
        $variable = $this->variableForm();
        // Decision #58: the Food form is the Product form without SKU, MRP
        // wording or a stock count, and with a preparation time.
        $food = $this->foodForm();
        $legacyVariants = ! $variable && $this->existingVariantCount() > 0;
        $gst = Field::select('gst_rate_id', 'GST rate', app(GstRateRepositoryContract::class)->options())->width(4)
            ->placeholder('Use the category default')
            ->hint('Price already includes GST. No GSTIN on your store means no GST is charged.');

        $config = FormConfig::make($this->isEditing() ? 'Edit item' : 'Add item')
            ->subtitle('Your item goes live on the storefront as soon as you save it.')
            ->section('Basic details', [
                ...$this->kindFields(),
                Field::text('name', 'Item name')->required()->width(6)
                    ->placeholder($food ? 'Paneer Butter Masala' : 'Green Capsicum'),
                $this->subcategoryField(),
                Field::textarea('short_description', 'Short description')->width(6)->rows(2)
                    ->placeholder($food ? 'Soft paneer in a rich, creamy tomato gravy.' : 'Crisp green capsicum, farm fresh.')
                    ->hint('Optional. One or two lines shown near the name.'),
                ...$this->foodTypeFields(),
            ], 'What the item is and where customers find it.', 'fa-solid fa-tag');

        if (($specifications = $this->attributeSectionFields()) !== []) {
            $config->section('Specifications', $specifications,
                'Details ZooneOne set up for this subcategory.', 'fa-solid fa-list-check');
        }

        $config->section($food ? 'Portions' : 'Product type', [
            Field::select('product_type', $food ? 'Portions' : 'Product type', $food ? [
                ProductType::Simple->value => 'One portion — one price',
                ProductType::Variable->value => 'Several portions — such as Half and Full',
            ] : [
                ProductType::Simple->value => 'Simple — one price and stock',
                ProductType::Variable->value => 'Variable — variations such as size or colour',
            ])->required()->width(6)->live()
                ->hint($food ? 'Each portion has its own price.' : 'A variable product has no price or stock of its own: each variation has them.'),
        ], null, 'fa-solid fa-shapes');

        $config->section($food ? 'Price & availability' : 'Price & stock', $variable
            ? [$gst, ...($food ? [$this->prepField()] : []), ...$this->extraPriceFields()]
            : [
                Field::text('unit_label', $food ? 'Portion' : 'Selling unit')->required()->width(4)
                    ->placeholder($food ? '1 plate' : '1 kg')
                    ->hint($food ? 'What one serving is: 1 plate, 6 pieces, 500 ml.' : 'What one of these is: 1 kg, 500 ml, 1 plate.'),
                Field::money('compare_at_rupees', $food ? 'Original price' : 'Original price (MRP)')->width(4)
                    ->hint('Optional. Shown struck through, with the discount worked out.'),
                Field::money('price_rupees', 'Selling price')->required()->width(4),
                ...($food ? [] : [Field::text('sku', 'SKU')->width(4)
                    ->hint('Optional. Your own code, unique in your store.')]),
                $gst,
                ...$this->stockFields(),
                ...$this->extraPriceFields(),
            ], match (true) {
                $variable && $food => 'The price and availability are set on each portion.',
                $variable => 'Price, stock and SKU are set on each variation.',
                $food => 'The price of one portion, and whether you are serving it.',
                default => 'The price and stock of this item.',
            }, 'fa-solid fa-indian-rupee-sign');

        if ($variable) {
            $config->section($food ? 'Portions and prices' : 'Variations', [
                Field::view('variations', 'Variations', 'seller-catalog::variations-field')->errorPrefixes('newVariants', 'variationPhotos'),
            ], $food ? 'Each portion you serve, with its own price.' : 'Add only the combinations you sell, each with its own price, stock and SKU.', 'fa-solid fa-layer-group');
        } elseif ($legacyVariants) {
            $config->section('Older sizes or packs', [
                Field::view('variants', 'Other sizes or packs', 'seller-catalog::variants-field'),
            ], 'Added before variable products existed. They keep selling as they are.', 'fa-solid fa-layer-group');
        }

        $config
            ->section('Photos', [
                Field::view('photos', 'Product photos', 'seller-catalog::photos-field'),
            ], 'Up to 8 photos, JPG, PNG or WebP, 10 MB each. We reduce them automatically. The first photo is the main image.', 'fa-solid fa-images')
            ->section('Product page', $this->productPageFields(),
                'What customers read in the Description, Specifications and Delivery & Returns tabs.',
                'fa-solid fa-file-lines')
            ->section('Status', [
                Field::view('status', 'Status', 'seller-catalog::review-field'),
            ], null, 'fa-solid fa-circle-check')
            ->submitLabel($this->isEditing() ? 'Save item' : 'Create item')
            ->cancelRoute('seller.item.index');

        // Variations (or older sizes and packs), once the product exists.
        if ($this->isEditing() && ($variable || $legacyVariants)) {
            $config->after('seller-catalog::variants-panel', ['itemId' => $this->itemId]);
        }

        return $config;
    }
}
