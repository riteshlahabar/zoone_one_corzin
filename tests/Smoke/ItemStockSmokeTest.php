<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Order\RejectOrderAction;
use App\Enums\OrderActor;
use App\Exceptions\CartLineDeniedException;
use App\Exceptions\CheckoutBlockedException;
use App\Models\Item;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Stock quantity: the seller sets it, an order takes from it, a rejection or
 * cancellation gives it back, and at 0 the item stops selling.
 *
 *   php artisan test --testsuite=Smoke
 */
final class ItemStockSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesSubcategories;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('stock');
    }

    public function test_the_seller_form_requires_a_stock_quantity(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', 'Paneer')
            ->set('form.unit_quantity', '200')->set('form.selling_unit_id', $this->unitId('g'))
            ->set('form.price_rupees', '90')
            ->set('form.stock_qty', '')
            ->call('submit')
            ->assertHasErrors(['form.stock_qty' => 'required']);
    }

    public function test_a_negative_stock_quantity_is_refused(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.stock_qty', '-3')
            ->call('submit')
            ->assertHasErrors(['form.stock_qty' => 'min']);
    }

    public function test_the_form_saves_the_quantity(): void
    {
        $item = $this->makePublishedItem();

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $item->id])
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.stock_qty', '12')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(12, $item->refresh()->stock_qty);
    }

    public function test_placing_an_order_takes_from_the_stock(): void
    {
        $item = $this->countedItem(10);

        $this->placeOrderFor($item, 3);

        $this->assertSame(7, $item->refresh()->stock_qty);
    }

    public function test_a_rejection_puts_the_stock_back(): void
    {
        $item = $this->countedItem(10);
        $order = $this->placeOrderFor($item, 3);

        app(RejectOrderAction::class)->handle($order, $this->owner, 'Out of fresh stock');

        $this->assertSame(10, $item->refresh()->stock_qty);
    }

    public function test_a_cancellation_puts_the_stock_back(): void
    {
        $item = $this->countedItem(10);
        $order = $this->placeOrderFor($item, 4);

        app(CancelOrderAction::class)->handle($order, OrderActor::Customer, 'Changed my mind', $this->customer);

        $this->assertSame(10, $item->refresh()->stock_qty);
    }

    public function test_an_item_at_zero_stops_selling(): void
    {
        $item = $this->countedItem(2);

        $this->placeOrderFor($item, 2);

        $item->refresh();
        $this->assertSame(0, $item->stock_qty);
        $this->assertFalse($item->isSellable());
        $this->assertSame('Out of stock', $item->unavailableReason());
        $this->assertFalse(Item::query()->sellable()->whereKey($item->id)->exists());
    }

    public function test_a_basket_cannot_hold_more_than_is_left(): void
    {
        $item = $this->countedItem(2);

        $this->expectException(CartLineDeniedException::class);

        $this->addToBasket($item, 3);
    }

    /** Stock sold elsewhere after the basket was filled is caught at checkout. */
    public function test_checkout_refuses_when_stock_ran_out_meanwhile(): void
    {
        $item = $this->countedItem(5);
        $cart = $this->addToBasket($item, 4);

        $item->forceFill(['stock_qty' => 2])->save();

        try {
            app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $this->makeAddress()));
            $this->fail('Checkout should have been refused.');
        } catch (CheckoutBlockedException $e) {
            $this->assertStringContainsString('Only 2', $e->getMessage());
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(2, $item->refresh()->stock_qty);
    }

    /** An item with no count (services, rows from before quantities) is never sold out. */
    public function test_an_uncounted_item_keeps_selling(): void
    {
        $item = $this->makePublishedItem();
        $this->assertNull($item->stock_qty);

        $this->placeOrderFor($item, 5);

        $this->assertNull($item->refresh()->stock_qty);
        $this->assertTrue($item->isSellable());
    }

    private function countedItem(int $qty): Item
    {
        $item = $this->makePublishedItem(price: '200');
        $item->forceFill(['stock_qty' => $qty])->save();

        return $item->refresh();
    }

    private function placeOrderFor(Item $item, int $quantity): Order
    {
        return app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($this->addToBasket($item, $quantity), $this->makeAddress()),
        );
    }
}
