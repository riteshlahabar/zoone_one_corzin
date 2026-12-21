<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\DeleteCatalogAttributeAction;
use App\Enums\AttributeInputType;
use App\Exceptions\DeleteBlockedException;
use App\Models\CartLine;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemListing;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Dynamic attributes of two subcategories, from the seller form to the
 * storefront: changing the subcategory, the first invalid field, a tampered
 * option, long variation names and the listing card's button.
 *
 *   php artisan test tests/Smoke/SubcategoryAttributesSmokeTest.php
 */
final class SubcategoryAttributesSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesSubcategories;
    use RefreshDatabase;

    private Category $shirts;

    private Category $mobiles;

    private CatalogAttribute $size;

    private CatalogAttribute $ram;

    private CatalogAttribute $fabric;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('attributes');
        $this->shirts = $this->ownCategory($this->category, name: 'Shirts');
        $this->mobiles = $this->ownCategory($this->category, name: 'Mobiles');
        $this->size = $this->attribute($this->shirts, 'Size', variation: true, options: ['M', 'Extra large with a very long descriptive name']);
        $this->fabric = $this->attribute($this->shirts, 'Fabric', options: ['Cotton']);
        $this->ram = $this->attribute($this->mobiles, 'RAM', variation: true, options: ['8 GB']);
    }

    /** @param  list<string>  $options */
    private function attribute(Category $subcategory, string $name, array $options, bool $variation = false): CatalogAttribute
    {
        $attribute = CatalogAttribute::query()->create([
            'category_id' => $subcategory->id, 'name' => $name, 'input_type' => AttributeInputType::Dropdown,
            'is_required' => true, 'is_variation' => $variation, 'sort_order' => 0,
        ]);
        foreach ($options as $position => $value) {
            $attribute->options()->create(['value' => $value, 'sort_order' => $position]);
        }

        return $attribute;
    }

    private function optionId(CatalogAttribute $attribute, int $position = 0): string
    {
        return (string) $attribute->options()->get()[$position]->id;
    }

    /** A new variable product with one priced variation row and no options chosen. */
    private function variableForm(Category $subcategory): mixed
    {
        return Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.name', 'Test product')
            ->set('form.category_id', (string) $subcategory->id)
            ->set('form.product_type', 'variable')
            ->call('addVariantRow')
            ->set('newVariants.0.price_rupees', '500')
            ->set('newVariants.0.stock_qty', '3');
    }

    private function savedShirt(int $sizePosition = 0): Item
    {
        $this->variableForm($this->shirts)
            ->set("attrs.{$this->fabric->id}", $this->optionId($this->fabric))
            ->set("newVariants.0.options.{$this->size->id}", $this->optionId($this->size, $sizePosition))
            ->call('submit')->assertHasNoErrors();

        return Item::query()->whereNull('parent_item_id')->where('name', 'Test product')->firstOrFail();
    }

    public function test_a_new_subcategory_drops_the_old_options_and_saves_only_its_own(): void
    {
        $form = $this->variableForm($this->shirts)
            ->set("attrs.{$this->fabric->id}", $this->optionId($this->fabric))
            ->set("newVariants.0.options.{$this->size->id}", $this->optionId($this->size))
            ->set('form.category_id', (string) $this->mobiles->id);

        $this->assertSame([], $form->get('attrs'));
        $this->assertSame([], $form->get('newVariants.0.options'));
        $this->assertSame('500', $form->get('newVariants.0.price_rupees'), 'The price typed so far stays.');

        $form->set("newVariants.0.options.{$this->ram->id}", $this->optionId($this->ram))
            ->call('submit')->assertHasNoErrors();

        $variant = Item::query()->whereNotNull('parent_item_id')->where('name', 'Test product')->sole();
        $this->assertSame([$this->ram->id], $variant->attributeValues()->pluck('attribute_id')->all());
    }

    public function test_an_option_of_another_subcategory_is_refused_in_a_tampered_request(): void
    {
        $this->variableForm($this->mobiles)
            ->set('newVariants.0.options', [$this->ram->id => $this->optionId($this->ram), $this->size->id => $this->optionId($this->size)])
            ->call('submit')
            ->assertHasErrors('newVariants.0.options');

        $this->assertSame(0, Item::query()->where('name', 'Test product')->count());
    }

    public function test_the_first_invalid_field_is_the_attribute_above_the_price(): void
    {
        Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.name', 'Test product')
            ->set('form.category_id', (string) $this->shirts->id)
            ->call('submit')
            ->assertHasErrors(["attrs.{$this->fabric->id}", 'form.price_rupees'])
            ->assertDispatched('crud-focus-invalid', field: "attrs.{$this->fabric->id}");
    }

    public function test_a_long_variation_name_ends_at_a_word_with_an_ellipsis(): void
    {
        $label = $this->savedShirt(sizePosition: 1)->variants()->sole()->unit_label;

        $this->assertSame('Extra large with a very long…', $label);
        $this->assertLessThanOrEqual(40, mb_strlen($label));
    }

    public function test_a_listing_card_sends_the_customer_to_choose_a_variation(): void
    {
        $shirt = $this->approveProduct($this->savedShirt());

        Livewire::actingAs($this->customer)->test(ItemListing::class, ['category' => $this->shirts->slug])
            ->assertSee('Choose Option')
            ->assertDontSee('Add to Cart')
            ->call('addToCart', $shirt->id)
            ->assertRedirect($shirt->publicUrl());

        $this->assertSame(0, CartLine::query()->count());
    }

    public function test_deleting_an_attribute_in_use_says_what_to_do(): void
    {
        $this->savedShirt();

        $this->expectException(DeleteBlockedException::class);
        $this->expectExceptionMessage('This attribute still has 1 listing using it. Clear it on those listings first.');

        app(DeleteCatalogAttributeAction::class)->handle($this->fabric);
    }
}
