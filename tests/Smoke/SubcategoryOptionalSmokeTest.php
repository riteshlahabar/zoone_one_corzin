<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\BusinessType;
use App\Enums\ItemStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemChangeRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\FillsTheItemForm;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * A product or dish without a subcategory is listed under its store's main
 * category (owner, 28-12-2026). Only variations need one. Files, services and
 * the customer's side are in SubcategoryOptionalReadersSmokeTest.
 *
 *   php artisan test tests/Smoke/SubcategoryOptionalSmokeTest.php
 */
final class SubcategoryOptionalSmokeTest extends TestCase
{
    use BuildsASellerCatalog, FillsTheItemForm, MakesSubcategories, RefreshDatabase;

    private const VARIATIONS = 'Size, colour and other options depend on the subcategory. Please choose a subcategory to add variations.';

    private const PORTIONS = 'Portions, such as Half and Full, depend on the subcategory. Please choose a subcategory to add portions.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('no-subcategory');
        $this->buildShirts();
    }

    public function test_a_product_is_saved_without_a_subcategory_and_may_get_one_later(): void
    {
        $form = $this->simple('Plain rice');
        $form->assertSeeText('Optional. Subcategory is required for variants (size, colour).')
            ->assertSeeText('Need another subcategory? Contact ZooneOne.')->assertDontSeeText('Without a subcategory');
        $this->assertFalse($this->starred($form));
        $form->call('submit')->assertHasNoErrors();

        $item = $this->named('Plain rice');
        $this->assertSame((int) $this->marketplaceCategory->id, (int) $item->category_id);
        $this->assertSame(ItemStatus::PendingReview, $item->status);

        // It opens with an empty box, saves as it is, takes a subcategory and gives it up again.
        $this->edit($item)->assertSet('form.category_id', '')->call('submit')->assertHasNoErrors();
        $this->assertSame((int) $this->marketplaceCategory->id, (int) $item->refresh()->category_id);
        $this->edit($item)->set('form.category_id', (string) $this->category->id)->call('submit')->assertHasNoErrors();
        $this->assertSame((int) $this->category->id, (int) $item->refresh()->category_id);
        $this->edit($item)->set('form.category_id', '')->call('submit')->assertHasNoErrors();
        $this->assertSame((int) $this->marketplaceCategory->id, (int) $item->refresh()->category_id);
    }

    public function test_a_variable_product_asks_for_the_subcategory_politely_and_keeps_what_was_typed(): void
    {
        $form = $this->variable('Shirt')->set('form.category_id', '');
        $this->assertTrue($this->starred($form));
        $form->assertSeeText(self::VARIATIONS)
            ->call('submit')
            ->assertHasErrors(['form.category_id' => 'required'])
            ->assertHasNoErrors('newVariants')
            ->assertDispatched('crud-focus-invalid', field: 'category_id');
        $this->assertSame(self::VARIATIONS, $form->errors()->first('form.category_id'));
        $this->assertSame(0, Item::query()->where('name', 'Shirt')->count());

        // Back to the same subcategory: the row and the specification are still there.
        $form->set('form.category_id', (string) $this->shirts->id)->call('submit')->assertHasNoErrors();
        $item = $this->named('Shirt');
        $this->assertSame(1, $item->variants()->count());
        $this->assertSame([$this->fabric->id], $item->attributeValues()->pluck('attribute_id')->all());

        // And only a variable product is marked required.
        $this->assertFalse($this->starred($this->simple('Rice')->set('form.product_type', 'variable')->set('form.product_type', 'simple')));
    }

    public function test_a_product_with_variations_cannot_give_its_subcategory_up(): void
    {
        $this->variable('Shirt')->call('submit')->assertHasNoErrors();
        $item = $this->named('Shirt');

        $form = $this->edit($item)->set('form.category_id', '')->call('submit')->assertHasErrors('form.category_id');
        $this->assertSame('This product has variations, and they depend on the subcategory. Please choose its subcategory again, or remove the variations first.', $form->errors()->first('form.category_id'));
        $this->assertSame((int) $this->shirts->id, (int) $item->refresh()->category_id);
        $this->assertSame(1, $item->variants()->count());
        $this->assertSame(1, $item->attributeValues()->count());
    }

    public function test_taking_the_subcategory_off_removes_its_details_only_when_confirmed(): void
    {
        $this->simple('Kurta')->set('form.category_id', (string) $this->shirts->id)
            ->set("attrs.{$this->fabric->id}", $this->option($this->fabric))
            ->set("attrs.{$this->size->id}", $this->option($this->size))->call('submit')->assertHasNoErrors();
        $item = $this->named('Kurta');

        $form = $this->edit($item)->set('form.category_id', '')
            ->assertSeeText('These saved details belong to the subcategory you took off:')
            ->call('submit')->assertHasErrors('removeStaleAttributes');
        $this->assertSame(2, $item->attributeValues()->count());

        $form->set('removeStaleAttributes', true)->call('submit')->assertHasNoErrors();
        $this->assertSame([(int) $this->marketplaceCategory->id, 0], [(int) $item->refresh()->category_id, $item->attributeValues()->count()]);
    }

    public function test_a_required_detail_does_not_hold_back_an_item_without_a_subcategory(): void
    {
        $this->simple('Cap')->set('form.category_id', (string) $this->shirts->id)->call('submit')->assertHasErrors("attrs.{$this->fabric->id}")
            ->set('form.category_id', '')->call('submit')->assertHasNoErrors();

        $this->assertSame(0, $this->named('Cap')->attributeValues()->count());
    }

    public function test_a_category_with_no_subcategories_does_not_block_the_seller(): void
    {
        Category::query()->where('parent_id', $this->marketplaceCategory->id)->update(['is_active' => false]);

        $this->simple('Plain rice')
            ->assertSeeText('There are no subcategories under Marketplace product yet. This item is listed under Marketplace product.')
            ->call('submit')->assertHasNoErrors();
        $this->assertSame((int) $this->marketplaceCategory->id, (int) $this->named('Plain rice')->category_id);

        $form = $this->simple('Shirt')->set('form.product_type', 'variable')->call('submit')->assertHasErrors('form.category_id');
        $this->assertSame('Size, colour and other options depend on the subcategory, and Marketplace product has none yet. Please contact ZooneOne to add one, or make it a simple product.', $form->errors()->first('form.category_id'));
    }

    public function test_the_seller_is_told_when_the_items_subcategory_was_switched_off(): void
    {
        $item = $this->makePublishedItem();
        $this->category->update(['is_active' => false]);

        $this->edit($item)->assertSet('form.category_id', '')
            ->assertSeeText('Its subcategory Biryani is switched off now. Choose another, or save to list it under Marketplace product.');
    }

    public function test_a_category_that_is_not_the_stores_own_is_refused_on_the_form_and_in_the_action(): void
    {
        $foreign = $this->makeForeignCategory();
        $foreignSub = Category::query()->create(['parent_id' => $foreign->id, 'name' => 'Cough', 'slug' => 'cough', 'sort_order' => 1, 'is_active' => true]);
        $extra = Category::query()->create(['business_type' => BusinessType::Product->value, 'name' => 'Books', 'slug' => 'books', 'sort_order' => 1, 'is_active' => true]);
        $extraSub = Category::query()->create(['parent_id' => $extra->id, 'name' => 'Novels', 'slug' => 'novels', 'sort_order' => 1, 'is_active' => true]);
        $off = $this->ownCategory($this->category, name: 'Old stock');
        $off->update(['is_active' => false]);
        $this->store->extraCategories()->attach($extra->id);

        // The box takes only a listed subcategory: not a main category, one switched off, or a list.
        foreach ([$foreign->id, $foreignSub->id, $extra->id, $off->id, $this->marketplaceCategory->id, 999999, 0, 'x', [$foreign->id]] as $posted) {
            $this->simple('Tampered')->set('form.category_id', is_array($posted) ? $posted : (string) $posted)
                ->call('submit')->assertHasErrors('form.category_id');
        }

        foreach ([$foreign->id, $foreignSub->id, $extra->id, 999999, 0] as $id) {
            $this->assertRefused(fn () => $this->upsert('Tampered', (int) $id), 'Choose a subcategory of this store');
        }

        $this->assertSame(0, Item::query()->where('name', 'Tampered')->count());
        $this->simple('Novel')->set('form.category_id', (string) $extraSub->id)->call('submit')->assertHasNoErrors();
    }

    public function test_the_actions_refuse_variations_without_a_subcategory(): void
    {
        $main = (int) $this->marketplaceCategory->id;
        $this->assertRefused(fn () => $this->upsert('Shirt', $main, ProductType::Variable), self::VARIATIONS);

        $plain = $this->upsert('Plain rice', $main);
        $this->assertRefused(fn () => app(SaveItemVariantAction::class)->handle($plain, VariantData::fromArray(['label' => '5 kg', 'price_rupees' => '90', 'stock_qty' => 1])), self::VARIATIONS);

        // An older pack counts too: its product stays in its subcategory.
        $packed = $this->upsert('Basmati', (int) $this->category->id);
        app(SaveItemVariantAction::class)->handle($packed, VariantData::fromArray(['label' => '5 kg', 'price_rupees' => '90', 'stock_qty' => 1]));
        $this->assertRefused(fn () => app(UpsertItemAction::class)->handle($this->data('Basmati', $main), $packed), self::VARIATIONS);
    }

    public function test_zooneone_approves_a_product_without_a_subcategory_and_the_change_to_one(): void
    {
        $this->simple('Plain rice')->call('submit')->assertHasNoErrors();
        $item = $this->named('Plain rice');
        $this->review($item)->call('approve')->assertHasNoErrors();
        $this->assertSame(ItemStatus::Published, $item->refresh()->status);

        $this->edit($item)->set('form.category_id', (string) $this->category->id)->call('submit')->assertHasNoErrors();
        $this->assertSame((int) $this->marketplaceCategory->id, (int) $item->refresh()->category_id, 'The change waits.');
        $this->edit($item)->assertSet('form.category_id', (string) $this->category->id);
        $this->review($item)->assertSeeText('No subcategory (listed under Marketplace product)')->assertSeeText('Biryani')->call('approve');
        $this->assertSame((int) $this->category->id, (int) $item->refresh()->category_id);

        $this->edit($item)->set('form.category_id', '')->call('submit')->assertHasNoErrors();
        $this->edit($item)->assertSet('form.category_id', '');
        $this->review($item)->call('approve');
        $this->assertSame((int) $this->marketplaceCategory->id, (int) $item->refresh()->category_id);
        $this->assertSame(0, ItemChangeRequest::query()->count());

        // A main category that ZooneOne switched off is not approved into the shop.
        $this->simple('Later')->call('submit');
        $this->marketplaceCategory->update(['is_active' => false]);
        $this->review($this->named('Later'))->call('approve')->assertSeeText('Its category or subcategory is switched off or does not belong to this store any more.');
        $this->assertSame(ItemStatus::PendingReview, $this->named('Later')->status);
    }

    public function test_a_dish_goes_without_one_and_its_portions_do_not(): void
    {
        $this->marketplaceCategory->update(['business_type' => BusinessType::Food->value]);
        $dish = fn (string $name): Testable => Livewire::actingAs($this->owner->fresh())->test(ItemForm::class)->set('form.name', $name)
            ->set('form.food_type', 'veg')->set('form.unit_quantity', '1')->set('form.selling_unit_id', $this->unitId('plate'))->set('form.price_rupees', '120');

        $dish('Masala dosa')->assertSeeText('Optional. Subcategory is required for portions.')
            ->assertSeeText('Need another subcategory? Contact ZooneOne.')->assertDontSeeText('Without a subcategory')->assertDontSeeText('variants (size, colour)')->call('submit')->assertHasNoErrors();
        $this->assertSame((int) $this->marketplaceCategory->id, (int) $this->named('Masala dosa')->category_id);

        $form = $dish('Thali')->set('form.product_type', 'variable')->assertSeeText(self::PORTIONS)->call('submit');
        $this->assertSame(self::PORTIONS, $form->errors()->first('form.category_id'));
    }

    private function starred(Testable $form): bool
    {
        return preg_match('/<label[^>]*>\s*Subcategory(\s|<!--.*?-->)*<span class="text-danger"/', $form->html()) === 1;
    }

    private function data(string $name, int $categoryId, ProductType $type = ProductType::Simple): ItemData
    {
        return ItemData::fromArray(['seller_id' => $this->store->id, 'category_id' => $categoryId, 'name' => $name,
            'unit_label' => '1 kg', 'price_rupees' => '120', 'product_type' => $type->value]);
    }

    private function upsert(string $name, int $categoryId, ProductType $type = ProductType::Simple): Item
    {
        return app(UpsertItemAction::class)->handle($this->data($name, $categoryId, $type));
    }

    private function assertRefused(callable $save, string $message): void
    {
        try {
            $save();
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }

        $this->fail('It was saved.');
    }
}
