<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Cart\UpdateCartLineAction;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Seller\DecideSellerAccountAction;
use App\Actions\Seller\UpdateStoreCategoriesAction;
use App\Actions\Support\SupportTicketAction;
use App\Enums\BusinessType;
use App\Enums\FoodType;
use App\Enums\ItemKind;
use App\Enums\SellerStatus;
use App\Exceptions\CartLineDeniedException;
use App\Exceptions\CheckoutBlockedException;
use App\Models\Category;
use App\Models\Item;
use App\Models\SupportTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerListingDetail;
use Modules\Admin\Vendor\Livewire\VendorListings;
use Modules\Customer\Catalog\Livewire\ItemListing;
use Modules\Customer\Support\Livewire\SupportTickets;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Item extra fields (10-12-2026): HSN/SAC, purchase price, max per order,
 * food type (Food stores only) and search tags.
 *
 *   php artisan test --testsuite=Smoke --filter=ItemExtraFieldsSmokeTest
 */
final class ItemExtraFieldsSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;
    use MakesSubcategories;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('extras');
    }

    private function fillBasics(mixed $form, string $name = 'Paneer tikka', string $price = '200'): mixed
    {
        return $form->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', $name)
            ->set('form.unit_quantity', '250')->set('form.selling_unit_id', $this->unitId('g'))
            ->set('form.price_rupees', $price)
            ->set('form.stock_qty', '10');
    }

    public function test_the_seller_form_saves_every_extra_field(): void
    {
        $this->fillBasics(Livewire::actingAs($this->owner)->test(ItemForm::class))
            ->set('form.purchase_rupees', '150.50')
            ->set('form.max_per_order', '3')
            ->set('form.hsn_code', '0402')
            ->call('submit')
            ->assertHasNoErrors();

        $item = Item::query()->where('name', 'Paneer tikka')->firstOrFail();

        $this->assertSame(15050, $item->purchase_price_paise, 'Rupees in, integer paise stored.');
        $this->assertSame(3, $item->max_per_order);
        $this->assertSame('0402', $item->hsn_code);
        $this->assertSame(4950, $item->margin_paise);
        $this->assertSame(FoodType::NotApplicable, $item->food_type, 'No food type outside a flagged vertical.');
        $this->assertArrayNotHasKey('purchase_price', $item->toArray(), 'Cost never serialises.');
    }

    public function test_bad_extras_get_their_own_messages_and_blank_means_none(): void
    {
        $this->fillBasics(Livewire::actingAs($this->owner)->test(ItemForm::class))
            ->set('form.hsn_code', '12ab')
            ->set('form.max_per_order', '0')
            ->set('form.purchase_rupees', '-5')
            ->call('submit')
            ->assertHasErrors(['form.hsn_code' => 'regex', 'form.max_per_order' => 'min', 'form.purchase_rupees' => 'min'])
            ->assertSee('The HSN/SAC code must be 4 to 8 digits');

        $this->fillBasics(Livewire::actingAs($this->owner)->test(ItemForm::class), 'Plain item')
            ->call('submit')->assertHasNoErrors();

        $plain = Item::query()->where('name', 'Plain item')->firstOrFail();
        $this->assertNull($plain->hsn_code);
        $this->assertNull($plain->purchase_price_paise);
        $this->assertNull($plain->max_per_order);
    }

    public function test_purchase_above_price_warns_but_still_saves(): void
    {
        $this->fillBasics(Livewire::actingAs($this->owner)->test(ItemForm::class), 'Loss leader', '100')
            ->set('form.purchase_rupees', '120')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(-2000, Item::query()->where('name', 'Loss leader')->firstOrFail()->margin_paise);
        $this->assertStringContainsString('higher than its selling price', (string) session('warning'));
    }

    public function test_margin_shows_on_the_seller_list(): void
    {
        $item = $this->makePublishedItem('Margin pack', '200');
        $item->forceFill(['purchase_price_paise' => 12000])->save();

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->assertSee('Margin')
            ->assertSee('80.00');
    }

    public function test_food_type_appears_only_for_a_food_store(): void
    {
        $this->actingAs($this->owner)->get(route('seller.item.create'))->assertOk()->assertDontSee('Food type');

        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();

        $this->actingAs($this->owner)->get(route('seller.item.create'))->assertOk()->assertSee('Food type');

        $this->fillBasics(Livewire::actingAs($this->owner)->test(ItemForm::class), 'Chicken roll')
            ->call('submit')
            ->assertHasErrors(['form.food_type' => 'required']);

        $this->fillBasics(Livewire::actingAs($this->owner)->test(ItemForm::class), 'Chicken roll')
            ->set('form.stock_qty', '')
            ->set('form.food_type', 'non_veg')
            ->call('submit')
            ->assertHasNoErrors();

        $item = Item::query()->where('name', 'Chicken roll')->firstOrFail();
        $this->assertSame(FoodType::NonVeg, $item->food_type);

        $this->approveProduct($item);
        $this->get(route('customer.item', ['id' => $item->id]))
            ->assertOk()->assertSee('food-dot', false)->assertSee('Non-veg');
    }

    /** Decisions #51 and #58: the Food form has no SKU or stock count, and has a preparation time. */
    public function test_the_food_form_keeps_only_food_fields(): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();

        $this->actingAs($this->owner)->get(route('seller.item.create'))->assertOk()
            ->assertSee('Price &amp; availability', false)->assertSee('Preparation time')
            ->assertDontSee('Stock quantity')->assertDontSee('Original price (MRP)');

        // A posted SKU or stock count is refused, not stored.
        $this->fillBasics(Livewire::actingAs($this->owner)->test(ItemForm::class), 'Dal makhani')
            ->set('form.food_type', 'veg')->set('form.sku', 'DAL-1')
            ->call('submit')
            ->assertHasErrors(['form.sku' => 'prohibited', 'form.stock_qty' => 'prohibited']);

        $this->fillBasics(Livewire::actingAs($this->owner)->test(ItemForm::class), 'Dal makhani')
            ->set('form.food_type', 'veg')->set('form.stock_qty', '')->set('form.prep_minutes', '25')
            ->set('form.is_in_stock', false)
            ->call('submit')
            ->assertHasNoErrors();

        $item = Item::query()->where('name', 'Dal makhani')->sole();
        $this->assertNull($item->stock_qty);
        $this->assertNull($item->sku);
        $this->assertSame(25, $item->prep_minutes);
        $this->assertFalse((bool) $item->is_in_stock, 'Unavailable is the food switch.');

        // Available again: sellable without any stock count.
        $item->forceFill(['is_in_stock' => true])->save();
        $this->approveProduct($item);
        $this->get(route('customer.item', ['id' => $item->id]))->assertOk()->assertSee('Ready in about');
    }

    /** A product has no preparation time. */
    public function test_the_product_form_refuses_a_preparation_time(): void
    {
        $this->fillBasics(Livewire::actingAs($this->owner)->test(ItemForm::class), 'Rice bag')
            ->set('form.prep_minutes', '10')
            ->call('submit')
            ->assertHasErrors(['form.prep_minutes' => 'prohibited']);
    }

    /** Decision #59: a listing never moves to a subcategory of another business type. */
    public function test_a_listing_cannot_change_business_type(): void
    {
        $item = $this->makePublishedItem('Plain rice');
        $foodRoot = Category::query()->create([
            'business_type' => BusinessType::Food->value, 'name' => 'Meals', 'slug' => 'meals', 'sort_order' => 0, 'is_active' => true,
        ]);
        $foodSub = Category::query()->create([
            'parent_id' => $foodRoot->id, 'name' => 'Thali', 'slug' => 'thali', 'sort_order' => 0, 'is_active' => true,
        ]);
        $this->store->forceFill(['category_id' => $foodRoot->id])->save();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A product listing cannot become a food listing.');

        app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id, 'category_id' => $foodSub->id, 'name' => 'Plain rice',
            'slug' => $item->slug, 'unit_label' => '1 plate', 'price_rupees' => '90', 'food_type' => 'veg',
        ]), $item);
    }

    public function test_max_per_order_is_enforced_in_cart_and_checkout(): void
    {
        $item = $this->makePublishedItem('Capped pack');
        $item->forceFill(['max_per_order' => 2])->save();

        $cart = $this->addToBasket($item, 2);

        try {
            $this->addToBasket($item, 1);
            $this->fail('A third one must be refused.');
        } catch (CartLineDeniedException $e) {
            $this->assertSame('You can buy at most 2 of Capped pack in one order.', $e->getMessage());
        }

        try {
            app(UpdateCartLineAction::class)->handle($cart->lines->first(), 3);
            $this->fail('Raising the line past the cap must be refused.');
        } catch (CartLineDeniedException $e) {
            $this->assertStringContainsString('at most 2', $e->getMessage());
        }

        // The seller lowers the cap after the basket was filled.
        $item->forceFill(['max_per_order' => 1])->save();

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('You can buy at most 1 of Capped pack in one order.');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->makeAddress()));
    }

    public function test_hsn_is_snapshotted_and_printed_on_the_invoice(): void
    {
        $item = $this->makePublishedItem('Ghee tin');
        $item->forceFill(['hsn_code' => '04059020'])->save();
        $this->store->account->forceFill(['gstin' => '27ABCDE1234F1Z5'])->save();

        $order = app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($this->addToBasket($item), $this->makeAddress()),
        );

        $item->forceFill(['hsn_code' => '1111'])->save();
        $line = $order->lines->first();
        $this->assertSame('04059020', $line->refresh()->hsn_code, 'A later edit never rewrites the order.');

        $html = view('invoice.gst', [
            'order' => $order->load(['lines', 'seller', 'customer']), 'registered' => true, 'interState' => false,
            'taxablePaise' => 0, 'gstPaise' => 0, 'cgstPaise' => 0, 'sgstPaise' => 0,
        ])->render();

        $this->assertStringContainsString('HSN/SAC', $html);
        $this->assertStringContainsString('04059020', $html);

        $this->actingAs($this->customer)->get(route('customer.order.invoice', $order->id))->assertOk();
    }

    public function test_storefront_search_matches_the_name(): void
    {
        $this->makePublishedItem('Hyderabadi special');
        $this->makePublishedItem('Plain rice');

        Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->set('search', 'hyderabadi')
            ->call('applyFilters')
            ->assertHasNoErrors()
            ->assertSee('Hyderabadi special')
            ->assertDontSee('Plain rice');

        Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->set('search', str_repeat('x', 101))
            ->call('applyFilters')
            ->assertHasErrors(['search' => 'max']);
    }

    public function test_import_reads_the_extra_columns(): void
    {
        $this->ownCategory($this->category, ItemKind::Product, null, 'biryani');
        $file = $this->sellerImportFile([
            ['biryani', 'Imported pack', '', '', '1 kg', '250', '1', '5', '', '200', '1006', '4', 'veg'],
        ]);

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->set('importFile', $file)
            ->call('import')
            ->assertHasNoErrors();

        $item = Item::query()->where('name', 'Imported pack')->firstOrFail();
        $this->assertSame(20000, $item->purchase_price_paise);
        $this->assertSame('1006', $item->hsn_code);
        $this->assertSame(4, $item->max_per_order);
        $this->assertSame(FoodType::NotApplicable, $item->food_type, 'Ignored outside a flagged vertical.');
    }

    /** @param  list<list<string>>  $rows */
    private function sellerImportFile(array $rows): File
    {
        $csv = implode(',', ItemList::IMPORT_COLUMNS)."\n";

        foreach ($rows as $row) {
            $csv .= '"'.implode('","', $row)."\"\n";
        }

        return UploadedFile::fake()->createWithContent('my-catalog.csv', $csv);
    }

    /** Points 69, 99: Vendor Details → Vendor Listings, filtered by Products, Food items or Services. */
    public function test_vendor_listings_filter_each_business_type_apart(): void
    {
        $this->makePublishedItem('Rice bag');
        $accountId = (int) $this->store->seller_account_id;
        $list = fn (string $type) => Livewire::actingAs($this->marketplaceAdmin)
            ->test(VendorListings::class, ['id' => $accountId])
            ->set('filters.business_type', $type);

        $list('product')->assertSee('Rice bag');
        $list('food')->assertDontSee('Rice bag');

        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();

        $list('food')->assertSee('Rice bag');
        $this->actingAs($this->owner)->get(route('admin.vendor.listings', ['id' => $accountId]))->assertForbidden();
    }

    /** Point 69, answer 11: admin deactivates a listing with a reason; it stops selling and the vendor sees why. */
    public function test_admin_deactivates_and_reactivates_a_listing_with_a_reason(): void
    {
        $item = $this->makePublishedItem('Doubtful tonic');
        $screen = Livewire::actingAs($this->marketplaceAdmin)
            ->test(SellerListingDetail::class, ['id' => $this->store->id, 'itemId' => $item->id]);

        $screen->call('withdraw', true)->assertHasErrors(['reason' => 'required'])
            ->set('reason', 'Health claims are not allowed.')->call('withdraw', true)->assertHasNoErrors();

        $item->refresh();
        $this->assertTrue((bool) $item->is_stock_blocked);
        $this->assertFalse($item->isSellable());
        $this->assertSame(200 * 100, $item->price_paise, 'Nothing else about the listing changes.');

        Livewire::actingAs($this->owner)->test(ItemList::class)->assertSee('Deactivated by ZooneOne')->assertSee('Health claims are not allowed.');

        $screen->set('reason', 'Claims removed by the vendor.')->call('withdraw', false);
        $this->assertTrue($item->refresh()->isSellable());
    }

    /** Requirements 3.8–3.9, answer 8: an extra category is removed only once it has no listings. */
    public function test_removing_an_extra_store_category_waits_for_its_listings(): void
    {
        $extra = Category::query()->create(['business_type' => $this->marketplaceCategory->business_type?->value, 'name' => 'Stationery', 'slug' => 'stationery', 'sort_order' => 8, 'is_active' => true]);
        $pens = Category::query()->create(['parent_id' => $extra->id, 'name' => 'Pens', 'slug' => 'pens', 'sort_order' => 1, 'is_active' => true]);
        $action = app(UpdateStoreCategoriesAction::class);

        $this->store->extraCategories()->attach($extra->id);
        $this->assertContains((int) $extra->id, $this->store->refresh()->marketplaceCategoryIds());

        $item = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id, 'category_id' => $pens->id, 'name' => 'Blue pen', 'unit_label' => '1 pc', 'price_rupees' => '10',
        ]));

        try {
            $action->remove($this->store, (int) $extra->id, $this->owner);
            $this->fail('A category with listings cannot be removed.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('1 listing', $e->getMessage());
        }

        $item->delete();
        $action->remove($this->store, (int) $extra->id, $this->owner);
        $this->assertNotContains((int) $extra->id, $this->store->refresh()->marketplaceCategoryIds());

        $this->expectException(\InvalidArgumentException::class);
        $action->remove($this->store, (int) $this->store->category_id, $this->owner);
    }

    /** Requirement 14: a legacy pending store is approved with its account; KYC stays its own status. */
    public function test_a_pending_legacy_store_is_approved_with_its_account(): void
    {
        $account = $this->store->account;
        $account->forceFill(['status' => SellerStatus::Pending->value])->save();
        $this->store->forceFill(['status' => SellerStatus::Pending->value])->save();

        app(DecideSellerAccountAction::class)->approve($account->refresh(), $this->marketplaceAdmin);

        $this->assertSame(SellerStatus::Approved, $this->store->refresh()->status);
    }

    /** Requirement 10: tickets are each person's own; admin replies and the status follows. */
    public function test_support_tickets_are_scoped_and_answered(): void
    {
        $tickets = app(SupportTicketAction::class);
        $ticket = $tickets->open($this->customer, 'customer', null, 'Late order', 'My order did not come today.');
        $this->assertSame(SupportTicket::OPEN, $ticket->status);

        $tickets->reply($ticket, $this->marketplaceAdmin, 'Checking with the store.', true);
        $this->assertSame(SupportTicket::ANSWERED, $ticket->refresh()->status);

        Livewire::actingAs($this->customer)->test(SupportTickets::class)
            ->set('ticketId', $ticket->id)->assertSee('Checking with the store.');

        // Another person's ticket is never shown.
        Livewire::actingAs($this->owner)->test(\Modules\Seller\Support\Livewire\SupportTickets::class)
            ->set('ticketId', $ticket->id)->assertStatus(404);
    }
}
