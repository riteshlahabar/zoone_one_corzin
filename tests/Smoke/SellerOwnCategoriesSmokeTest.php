<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\ItemKind;
use App\Enums\SuperCategoryType;
use App\Models\Category;
use App\Models\Item;
use App\Models\SellerCategory;
use App\Models\SuperCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ProductCategoryForm;
use Modules\Seller\Catalog\Livewire\ProductCategoryList;
use Modules\Seller\Catalog\Livewire\ServiceCategoryForm;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Tests\Smoke\Concerns\BuildsARivalStore;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesSellerCategories;
use Tests\TestCase;

/**
 * The seller's own product / service categories: the screens, their rules
 * (linked category must be the store's own and of the matching kind), the
 * item and service forms listing only own categories of their kind, and IDOR.
 *
 *   php artisan test --testsuite=Smoke --filter=SellerOwnCategoriesSmokeTest
 */
final class SellerOwnCategoriesSmokeTest extends TestCase
{
    use BuildsARivalStore, BuildsASellerStore, MakesSellerCategories, RefreshDatabase;

    private Category $registered;

    private Category $unregistered;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('own-cats', SuperCategoryType::Both);
        $this->registered = $this->vertical->categories()->create([
            'name' => 'Home & Kitchen', 'slug' => 'home-kitchen', 'sort_order' => 1, 'is_active' => true,
        ]);
        $this->unregistered = $this->vertical->categories()->create([
            'name' => 'Garden', 'slug' => 'garden', 'sort_order' => 2, 'is_active' => true,
        ]);
        $this->store->categories()->attach($this->registered->id);
        $this->actingAs($this->owner);
    }

    public function test_a_seller_creates_edits_and_deactivates_a_category(): void
    {
        Livewire::test(ProductCategoryForm::class)
            // Pre-selected with the store's registered category; active and sort 0 by default.
            ->assertSet('form.category_id', (string) $this->registered->id)
            ->assertSet('form.is_active', true)
            ->assertSet('form.sort_order', '0')
            ->set('form.name', 'Cold drinks')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('seller.product-category.index'));

        $row = SellerCategory::query()->sole();
        $this->assertSame([(int) $this->store->id, ItemKind::Product, (int) $this->registered->id],
            [(int) $row->seller_id, $row->kind, (int) $row->category_id]);

        Livewire::test(ProductCategoryForm::class, ['id' => $row->id])
            ->assertSet('form.name', 'Cold drinks')
            ->set('form.name', 'Juices')->set('form.sort_order', '3')
            ->call('submit')->assertHasNoErrors();
        $this->assertSame(['Juices', 3], [$row->refresh()->name, $row->sort_order]);

        Livewire::test(ProductCategoryList::class)->assertSee('Juices')->assertSee('Home &amp; Kitchen', false)
            ->call('rowAction', 'toggle', $row->id);
        $this->assertFalse($row->refresh()->is_active);
    }

    public function test_each_field_has_its_own_message(): void
    {
        $this->ownCategory($this->registered, ItemKind::Product, null, 'Snacks');

        Livewire::test(ProductCategoryForm::class)
            ->set('form.name', 'S')->set('form.category_id', '')->set('form.sort_order', '-1')
            ->call('submit')
            ->assertHasErrors(['form.name' => 'min', 'form.category_id' => 'required', 'form.sort_order' => 'min'])
            ->assertDispatched('crud-focus-invalid', field: 'name')
            ->set('form.name', str_repeat('x', 51))->call('submit')->assertHasErrors(['form.name' => 'max'])
            // Unique per store and kind…
            ->set('form.name', 'Snacks')->set('form.category_id', (string) $this->registered->id)
            ->set('form.sort_order', '0')->call('submit')->assertHasErrors(['form.name']);

        // …but the same name is fine as a service category.
        Livewire::test(ServiceCategoryForm::class)->set('form.name', 'Snacks')->call('submit')->assertHasNoErrors();
    }

    public function test_the_linked_category_must_be_the_stores_own_and_of_a_matching_type(): void
    {
        $serviceTypeCategory = Category::query()->create([
            'super_category_id' => SuperCategory::forType(SuperCategoryType::Service)->id,
            'name' => 'Plumbing', 'slug' => 'plumbing', 'sort_order' => 1, 'is_active' => true,
        ]);
        // Registered, but under the Services type: offered for service categories only.
        $this->store->categories()->attach($serviceTypeCategory->id);

        Livewire::test(ProductCategoryForm::class)
            ->assertDontSee('Garden')->assertDontSee('Plumbing')
            ->set('form.name', 'Pots')->set('form.category_id', (string) $this->unregistered->id)
            ->call('submit')->assertHasErrors(['form.category_id'])
            ->set('form.category_id', (string) $serviceTypeCategory->id)
            ->call('submit')->assertHasErrors(['form.category_id']);

        Livewire::test(ServiceCategoryForm::class)
            ->set('form.name', 'Pipes')->set('form.category_id', (string) $serviceTypeCategory->id)
            ->call('submit')->assertHasNoErrors();
        $this->assertSame(0, SellerCategory::query()->where('kind', 'product')->count());
    }

    public function test_item_and_service_forms_list_only_own_categories_of_their_kind(): void
    {
        $this->ownCategory($this->registered, ItemKind::Product, null, 'Bottles');
        $this->ownCategory($this->registered, ItemKind::Service, null, 'Engraving');
        $this->ownCategory($this->registered, ItemKind::Product, null, 'Retired')->update(['is_active' => false]);
        $this->ownCategory($this->registered, ItemKind::Product, $this->rivalStore(), 'Rival shelf');

        Livewire::test(ItemForm::class)->assertSee('Bottles')
            ->assertDontSee('Engraving')->assertDontSee('Retired')->assertDontSee('Rival shelf');
        Livewire::test(ServiceForm::class)->assertSee('Engraving')
            ->assertDontSee('Bottles')->assertDontSee('Rival shelf');
    }

    public function test_another_stores_category_is_refused_everywhere(): void
    {
        $rivalShelf = $this->ownCategory($this->registered, ItemKind::Product, $this->rivalStore(), 'Rival shelf');

        Livewire::test(ItemForm::class)
            ->set('form.name', 'Hijack')->set('form.seller_category_id', (string) $rivalShelf->id)
            ->set('form.unit_label', '1 piece')->set('form.price_rupees', '10')->set('form.stock_qty', '1')
            ->call('submit')->assertHasErrors(['form.seller_category_id']);
        $this->assertSame(0, Item::query()->count());

        $this->get(route('seller.product-category.edit', ['id' => $rivalShelf->id]))->assertNotFound();

        foreach (['edit', 'toggle', 'delete'] as $action) {
            Livewire::test(ProductCategoryList::class)->call('rowAction', $action, $rivalShelf->id)->assertNoRedirect();
        }
        $this->assertTrue($rivalShelf->refresh()->is_active);

        // A product category id is not a service category either.
        $own = $this->ownCategory($this->registered);
        $this->get(route('seller.service-category.edit', ['id' => $own->id]))->assertNotFound();
    }

    public function test_delete_is_blocked_while_items_use_the_category(): void
    {
        $used = $this->ownCategory($this->registered, ItemKind::Product, null, 'Used');
        $empty = $this->ownCategory($this->registered, ItemKind::Product, null, 'Empty');
        Item::query()->create([
            'seller_id' => $this->store->id, 'category_id' => $this->registered->id, 'seller_category_id' => $used->id,
            'name' => 'Mug', 'slug' => 'mug', 'unit_label' => '1 piece', 'price_paise' => 100,
        ]);

        Livewire::test(ProductCategoryList::class)->assertSee('Used')->call('rowAction', 'delete', $used->id)
            ->assertSee('still has items');
        $this->assertNotNull($used->fresh());

        Livewire::test(ProductCategoryList::class)->call('rowAction', 'delete', $empty->id);
        $this->assertNull($empty->fresh());
    }

    public function test_menu_entries_follow_what_the_store_sells(): void
    {
        // A Product store: no service categories (the Both store's menus are in SellerServicesMenuSmokeTest).
        $this->store->update(['super_category_id' => SuperCategory::forType(SuperCategoryType::Product)->id]);

        $this->get(route('seller.product-category.index'))->assertOk()->assertSee('Product categories');
        $this->get(route('seller.item.index'))->assertSee('Product categories')->assertDontSee('Service categories');
        $this->get(route('seller.service-category.create'))->assertNotFound();
    }
}
