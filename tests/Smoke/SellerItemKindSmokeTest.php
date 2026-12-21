<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Modules\Seller\Catalog\Livewire\ServiceList;
use Modules\Seller\Shell\SellerMenu;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * What a store may add follows its marketplace category's business type: a Product store
 * adds products, a Services store services, and a store of several types picks one on
 * the add screen. Every row records its kind.
 *
 *   php artisan test --filter=SellerItemKindSmokeTest
 */
final class SellerItemKindSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;
    use MakesSubcategories;

    private Category $category;

    private function storeOfType(BusinessType $type): void
    {
        $this->buildApprovedStore('kind-'.$type->value, $type);

        $this->category = Category::query()->create([
            'business_type' => $this->vertical->value,
            'parent_id' => $this->marketplaceCategory->id,
            'name' => 'Shelf '.$type->value,
            'slug' => 'shelf-'.$type->value,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($this->owner);
    }

    public function test_a_both_store_chooses_product_or_service_on_the_add_screen(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        $this->storeOfType(BusinessType::Product);

        $this->get(route('seller.item.create'))->assertOk()
            ->assertSee('What are you adding?')->assertSee('Stock quantity');
        $this->get(route('seller.service.create'))->assertOk()
            ->assertSee('What are you adding?')->assertSee('Shortest time (minutes)');

        Livewire::test(ItemForm::class)
            ->assertSet('form.kind', 'product')
            ->call('switchKind', 'service')
            ->assertRedirect(route('seller.service.create'));

        Livewire::test(ServiceForm::class)
            ->assertSet('form.kind', 'service')
            ->call('switchKind', 'product')
            ->assertRedirect(route('seller.item.create'));
    }

    public function test_a_both_store_saves_each_kind_from_its_own_form(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        $this->storeOfType(BusinessType::Product);

        Livewire::test(ItemForm::class)
            ->set('form.name', 'Steel Bottle')
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.unit_quantity', '1')->set('form.selling_unit_id', $this->unitId('piece'))
            ->set('form.price_rupees', '349')
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasNoErrors();

        Livewire::test(ServiceForm::class)
            ->set('form.name', 'Bottle Engraving')
            ->set('form.category_id', (string) $this->ownCategory($this->category, ItemKind::Service)->id)
            ->set('form.price_rupees', '199')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(ItemKind::Product, Item::query()->where('name', 'Steel Bottle')->sole()->kind);
        $service = Item::query()->where('name', 'Bottle Engraving')->sole();
        $this->assertSame(ItemKind::Service, $service->kind);
        $this->assertSame(ItemKind::Service, $service->packages()->sole()->kind);
    }

    public function test_the_item_kind_decides_which_edit_form_opens(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        $this->storeOfType(BusinessType::Product);
        $service = $this->makeItem(ItemKind::Service);
        $product = $this->makeItem(ItemKind::Product);

        $this->get(route('seller.item.edit', ['id' => $service->id]))
            ->assertRedirect(route('seller.service.edit', ['id' => $service->id]));
        $this->get(route('seller.service.edit', ['id' => $product->id]))
            ->assertRedirect(route('seller.item.edit', ['id' => $product->id]));
        // No choice once the row exists.
        $this->get(route('seller.item.edit', ['id' => $product->id]))->assertOk()
            ->assertDontSee('What are you adding?');

        // A Both store's services live on their own list, which opens their form;
        // its product list no longer holds them.
        Livewire::test(ServiceList::class)->call('rowAction', 'edit', $service->id)
            ->assertRedirect(route('seller.service.edit', ['id' => $service->id]));
        Livewire::test(ItemList::class)->call('rowAction', 'edit', $service->id)->assertNoRedirect();
        Livewire::test(ItemList::class)->call('rowAction', 'edit', $product->id)
            ->assertRedirect(route('seller.item.edit', ['id' => $product->id]));
    }

    public function test_the_add_button_and_menu_follow_the_store_type(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        $this->storeOfType(BusinessType::Product);
        $this->get(route('seller.item.index'))->assertOk()->assertSee('Add product');
        $this->assertSame(['Add item', 'Add service'], $this->addLinks());

        $this->moveStoreTo(BusinessType::Product);
        $this->get(route('seller.item.index'))->assertOk()->assertSee('Add item')->assertDontSee('Add service');
        $this->assertSame(['Add item'], $this->addLinks());

        $this->moveStoreTo(BusinessType::Service);
        $this->get(route('seller.item.index'))->assertOk()->assertSee('Add service');
        $this->assertSame(['Add service'], $this->addLinks());
        $this->get(route('seller.item.create'))->assertRedirect(route('seller.service.create'));
    }

    public function test_a_product_store_is_preset_and_saves_products(): void
    {
        $this->storeOfType(BusinessType::Product);

        $this->get(route('seller.item.create'))->assertOk()->assertDontSee('What are you adding?');
        $this->get(route('seller.service.create'))->assertRedirect(route('seller.item.create'));

        // A crafted call cannot switch a Product store to the service form.
        Livewire::test(ItemForm::class)->call('switchKind', 'service')->assertNoRedirect();

        $this->assertSame(ItemKind::Product, $this->makeItem(ItemKind::Product)->kind);
    }

    public function test_the_subcategory_list_holds_only_the_stores_own_category(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        $this->storeOfType(BusinessType::Product);
        $otherRoot = Category::query()->create([
            'business_type' => BusinessType::Product->value,
            'name' => 'Other Market', 'slug' => 'other-market', 'sort_order' => 1, 'is_active' => true,
        ]);
        $foreign = Category::query()->create([
            'parent_id' => $otherRoot->id,
            'name' => 'Foreign Shelf', 'slug' => 'foreign-shelf', 'sort_order' => 1, 'is_active' => true,
        ]);

        $this->get(route('seller.item.create'))->assertSee('Shelf both')->assertDontSee('Foreign Shelf');

        // Another category's subcategory is refused on the service form too.
        Livewire::test(ServiceForm::class)
            ->set('form.name', 'Repair')
            ->set('form.category_id', (string) $foreign->id)
            ->set('form.price_rupees', '99')
            ->call('submit')
            ->assertHasErrors(['form.category_id']);
    }

    public function test_the_action_refuses_a_kind_the_store_does_not_sell(): void
    {
        $this->storeOfType(BusinessType::Product);

        $this->expectException(InvalidArgumentException::class);
        $this->makeItem(ItemKind::Service);
    }

    public function test_a_services_store_cannot_add_a_product(): void
    {
        $this->storeOfType(BusinessType::Service);

        $this->expectException(InvalidArgumentException::class);
        $this->makeItem(ItemKind::Product);
    }

    private function makeItem(ItemKind $kind): Item
    {
        return app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id,
            'category_id' => $this->category->id,
            'kind' => $kind,
            'name' => 'A '.$kind->value,
            'unit_label' => $kind === ItemKind::Service ? 'service' : '1 piece',
            'price_rupees' => '100',
        ]));
    }

    /** The store's marketplace category changes business type. */
    private function moveStoreTo(BusinessType $type): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => $type->value])->save();
        // A fresh user, so the sidebar does not read a cached seller relation.
        $this->actingAs($this->owner->fresh());
    }

    /** @return list<string> */
    private function addLinks(): array
    {
        $menu = app(SellerMenu::class)->for($this->store->fresh(), mayTrade: true);

        // Add links live in two groups now: Catalog (products) and Services.
        return collect($menu)->flatMap(fn (array $group) => $group['children'] ?? [])->pluck('label')
            ->filter(fn (string $label) => str_starts_with($label, 'Add '))->values()->all();
    }
}
