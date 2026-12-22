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
        $words = $this->words();
        $legacyVariants = ! $variable && $this->existingVariantCount() > 0;
        // Live: the GST rate changes the "You will receive" lines (commission is taken without GST).
        $gst = Field::select('gst_rate_id', 'GST rate', app(GstRateRepositoryContract::class)->options())->width(4)->live()
            ->placeholder('Use the category default')
            ->hint('Price already includes GST. No GSTIN on your store means no GST is charged.');

        $config = FormConfig::make($this->isEditing() ? $words->editItem : $words->addItem)
            ->section('Approval', [
                Field::view('approval', 'Status', 'seller-catalog::approval-notice')->fullWidth(),
            ], null, 'fa-solid fa-circle-check')
            ->section('Basic details', [
                ...$this->kindFields(),
                Field::text('name', ucfirst($words->noun).' name')->required()->width(6)
                    ->placeholder($food ? 'Paneer Butter Masala' : 'Green Capsicum'),
                $this->subcategoryField(),
                Field::textarea('short_description', 'Short description')->width(6)->rows(2)
                    ->placeholder($food ? 'Soft paneer in a rich, creamy tomato gravy.' : 'Crisp green capsicum, farm fresh.')
                    ->hint('Optional. One or two lines shown near the name.'),
                ...$this->foodTypeFields(),
            ], "What the {$words->noun} is and where customers find it.", 'fa-solid fa-tag');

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
                ...$this->unitFields(),
                Field::money('compare_at_rupees', $food ? 'Original price' : 'Original price (MRP)')->width(3)
                    ->hint('Optional. Shown struck through, with the discount worked out.'),
                Field::money('price_rupees', 'Selling price')->required()->width(3)
                    ->below('seller-catalog::receive-line', ['for' => 'unit']),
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
            ], 'Added before variable '.str($words->product)->plural().' existed. They keep selling as they are.', 'fa-solid fa-layer-group');
        }

        $config
            ->section('Photos', [
                Field::view('photos', ucfirst($words->product).' photos', 'seller-catalog::photos-field'),
            ], 'Up to 8 photos, JPG, PNG or WebP, 10 MB each. We reduce them automatically. The first photo is the main image.', 'fa-solid fa-images')
            ->section(ucfirst($words->product).' page', $this->productPageFields(),
                'What customers read in the Description, Specifications and Delivery & Returns tabs.',
                'fa-solid fa-file-lines')
            ->submitLabel($this->isEditing() ? 'Save '.$words->noun : 'Send for approval')
            ->cancelRoute('seller.item.index');

        // Variations (or older sizes and packs), once the product exists.
        if ($this->isEditing() && ($variable || $legacyVariants)) {
            $config->after('seller-catalog::variants-panel', ['itemId' => $this->itemId]);
        }

        return $config;
    }
}
