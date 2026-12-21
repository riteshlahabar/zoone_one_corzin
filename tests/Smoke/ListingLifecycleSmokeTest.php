<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Enums\AttributeInputType;
use App\Models\CartLine;
use App\Models\CatalogAttribute;
use App\Models\Item;
use App\Models\ItemImage;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * The focused regression file approved with decision #60: listing deletion
 * (#43), messages on list actions (#19/#60), subcategory attribute rules
 * (points 14, 16, 50), SKU uniqueness (decision 9) and decimal rupee storage (#42).
 */
final class ListingLifecycleSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesSubcategories;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->buildBasketFixture('lifecycle');
    }

    public function test_an_unordered_listing_is_deleted_with_its_cart_lines_and_photos(): void
    {
        $item = $this->makePublishedItem('Mangoes', '120');
        Storage::disk('public')->put('products/'.$this->store->id.'/mango.jpg', 'x');
        ItemImage::query()->create(['item_id' => $item->id, 'path' => 'products/'.$this->store->id.'/mango.jpg', 'position' => 0]);
        $this->addToBasket($item);

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->call('rowAction', 'delete', $item->id)
            ->assertSet('notice.variant', 'success')
            ->assertSee('"Mangoes" was deleted.');

        $this->assertNull(Item::query()->find($item->id));
        $this->assertSame(0, CartLine::query()->count(), 'Removed from carts.');
        Storage::disk('public')->assertMissing('products/'.$this->store->id.'/mango.jpg');
    }

    public function test_an_ordered_listing_cannot_be_deleted_and_says_so_on_the_list(): void
    {
        $item = $this->makePublishedItem('Bananas', '150');
        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($this->addToBasket($item), $this->makeAddress()));

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->call('rowAction', 'delete', $item->id)
            ->assertSet('notice.variant', 'danger')
            ->assertSee('cannot be deleted. Mark it unavailable');

        $this->assertNotNull(Item::query()->find($item->id));
        $this->assertNull(session('error'), 'Shown on the list, not left for a later page.');
    }

    public function test_required_attributes_and_removed_values_need_the_seller(): void
    {
        $subcategory = $this->ownCategory($this->category);
        $other = $this->ownCategory($this->category, null, null, 'other-sub');
        $origin = CatalogAttribute::query()->create(['category_id' => $subcategory->id, 'name' => 'Origin',
            'input_type' => AttributeInputType::Text, 'is_required' => true, 'is_variation' => false, 'sort_order' => 0]);

        $form = Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.category_id', (string) $subcategory->id)
            ->set('form.name', 'Alphonso')->set('form.unit_quantity', '1')->set('form.selling_unit_id', $this->unitId('kg'))
            ->set('form.price_rupees', '300')->set('form.compare_at_rupees', '250')
            ->set('form.stock_qty', '5')->set('form.sku', 'MANGO-1')
            ->call('submit')
            ->assertHasErrors(["attrs.{$origin->id}" => 'required', 'form.price_rupees']);

        $form->set("attrs.{$origin->id}", 'Ratnagiri')->set('form.compare_at_rupees', '350')
            ->call('submit')->assertHasNoErrors();

        $item = Item::query()->where('name', 'Alphonso')->sole();
        $this->assertSame('Ratnagiri', $item->attributeValues()->sole()->value);

        // Moving it to a subcategory without Origin asks before dropping the value.
        $edit = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id])
            ->set('form.category_id', (string) $other->id)
            ->call('submit')
            ->assertHasErrors(['removeStaleAttributes' => 'accepted']);
        $this->assertSame(1, $item->attributeValues()->count());

        $edit->set('removeStaleAttributes', true)->call('submit')->assertHasNoErrors();
        $this->assertSame(0, $item->attributeValues()->count());

        // The SKU is unique within the store.
        Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.category_id', (string) $other->id)
            ->set('form.name', 'Kesar')->set('form.unit_quantity', '1')->set('form.selling_unit_id', $this->unitId('kg'))
            ->set('form.price_rupees', '200')->set('form.stock_qty', '5')->set('form.sku', 'mango-1')
            ->call('submit')
            ->assertHasErrors(['form.sku']);
    }

    public function test_money_is_stored_in_decimal_rupees_and_read_back_exactly(): void
    {
        $item = $this->makePublishedItem('Cashews', '499.50');

        $this->assertSame(49950, Money::fromDecimal(DB::table('items')->where('id', $item->id)->value('selling_price'))->toPaise());
        $this->assertSame(49950, $item->refresh()->price_paise);
        $this->assertSame('0.05', Money::fromPaise(5)->toDecimal());
        $this->assertSame(-1205, Money::fromDecimal('-12.05')->toPaise());
        $this->assertSame(4294967295, Money::fromDecimal('42949672.95')->toPaise());
    }
}
