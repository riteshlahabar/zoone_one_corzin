<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

/** The item import's "Download sample" file: rows that pass its rules, and what its columns mean. */
trait ItemImportSample
{
    /**
     * "Download sample": a product and one more size of it as a variant row,
     * or a second product when the store has no subcategory for variants.
     *
     * @return list<array<string, string>>
     */
    private function ownItemSample(): array
    {
        $subcategory = $this->sampleSubcategoryName();

        if ($this->foodStore()) {
            return [
                ['subcategory' => $subcategory, 'name' => 'Paneer Tikka',
                    'unit_label' => '1 plate', 'price_rupees' => '320.00', 'is_in_stock' => 'yes',
                    'purchase_rupees' => '', 'hsn_code' => '', 'max_per_order' => '5', 'food_type' => 'veg'],
                $subcategory === ''
                    ? ['name' => 'Veg Biryani', 'unit_label' => '1 plate', 'price_rupees' => '180', 'is_in_stock' => 'yes']
                    : ['name' => '', 'unit_label' => 'Half plate', 'price_rupees' => '180', 'is_in_stock' => 'yes',
                        'variant_of' => 'Paneer Tikka'],
            ];
        }

        return [
            ['subcategory' => $subcategory, 'name' => 'Alphonso Mango', 'sku' => 'MANGO-1KG',
                'unit_label' => '1 kg', 'price_rupees' => '349.00', 'is_in_stock' => 'yes', 'stock_qty' => '40',
                'purchase_rupees' => '280', 'hsn_code' => '0804', 'max_per_order' => '5', 'food_type' => 'veg'],
            $subcategory === ''
                ? ['name' => 'Kesar Mango', 'sku' => 'KESAR-1KG', 'unit_label' => '1 kg', 'price_rupees' => '299', 'is_in_stock' => 'yes',
                    'stock_qty' => '20']
                : ['name' => '', 'sku' => 'MANGO-2KG', 'unit_label' => '2 kg', 'price_rupees' => '679', 'is_in_stock' => 'yes',
                    'stock_qty' => '20', 'variant_of' => 'Alphonso Mango'],
        ];
    }

    /** @var array<string, string> */
    private const SAMPLE_NOTES = [
        'subcategory' => 'Optional. Name of a subcategory of your marketplace category (ask ZooneOne to add one). Left empty, a new product is listed under your main category; an existing product stays where it is. Needed for a product that has "Variant of" rows, because size, colour and other options depend on the subcategory. Blank on a variant row.',
        'name' => 'The name of one of your products updates that product; a new name adds one.',
        'unit_label' => 'A quantity and a unit ZooneOne offers: 1 kg, 500 g, 1 plate. A row with "Variant of" may use any name, such as Half plate.',
        'variant_of' => 'Name of one of your products (earlier rows count) to add this row as another size or pack.',
        'hsn_code' => '4 to 8 digits, e.g. 0804 (keep the leading zero).',
        'food_type' => 'Veg, Non-veg, Egg or Not applicable.',
    ];
}
