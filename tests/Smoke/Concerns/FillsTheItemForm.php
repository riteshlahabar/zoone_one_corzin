<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\AttributeInputType;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Item;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\ProductApproval\Livewire\ProductApprovalReview;
use Modules\Seller\Catalog\Livewire\ItemForm;

/**
 * The seller's item form filled in, with and without a subcategory. Shirts is
 * a subcategory with a Size to make variations of and a required Fabric.
 * Needs BuildsAnOrder and MakesSubcategories.
 */
trait FillsTheItemForm
{
    private Category $shirts;

    private CatalogAttribute $size;

    private CatalogAttribute $fabric;

    private function buildShirts(): void
    {
        $this->shirts = $this->ownCategory($this->category, name: 'Shirts');
        $this->size = $this->attribute('Size', ['M', 'L'], variation: true);
        $this->fabric = $this->attribute('Fabric', ['Cotton', 'Linen']);
    }

    private function simple(string $name): Testable
    {
        return Livewire::actingAs($this->owner)->test(ItemForm::class)->set('form.name', $name)
            ->set('form.unit_quantity', '1')->set('form.selling_unit_id', $this->unitId('kg'))
            ->set('form.price_rupees', '100')->set('form.stock_qty', '10');
    }

    /** Filled in completely, under Shirts. */
    private function variable(string $name): Testable
    {
        return $this->simple($name)->set('form.category_id', (string) $this->shirts->id)->set('form.product_type', 'variable')
            ->set("attrs.{$this->fabric->id}", $this->option($this->fabric))->call('addVariantRow')
            ->set("newVariants.0.options.{$this->size->id}", $this->option($this->size))
            ->set('newVariants.0.price_rupees', '500')->set('newVariants.0.stock_qty', '3');
    }

    private function edit(Item $item): Testable
    {
        return Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id]);
    }

    private function review(Item $item): Testable
    {
        return Livewire::actingAs($this->marketplaceAdmin)->test(ProductApprovalReview::class, ['id' => $item->id]);
    }

    private function named(string $name): Item
    {
        return Item::query()->whereNull('parent_item_id')->where('name', $name)->sole();
    }

    /** @param  list<string>  $options */
    private function attribute(string $name, array $options, bool $variation = false): CatalogAttribute
    {
        $attribute = CatalogAttribute::query()->create([
            'category_id' => $this->shirts->id, 'name' => $name, 'input_type' => AttributeInputType::Dropdown,
            'is_required' => true, 'is_variation' => $variation, 'sort_order' => 0,
        ]);
        foreach ($options as $position => $value) {
            $attribute->options()->create(['value' => $value, 'sort_order' => $position]);
        }

        return $attribute;
    }

    private function option(CatalogAttribute $attribute): string
    {
        return (string) $attribute->options()->firstOrFail()->id;
    }
}
