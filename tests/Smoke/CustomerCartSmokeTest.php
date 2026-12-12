<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Cart\ClearCartAction;
use App\Actions\Cart\RemoveCartLineAction;
use App\Actions\Cart\UpdateCartLineAction;
use App\Actions\Seller\ApproveSellerAction;
use App\Enums\DeliveryType;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Exceptions\CartLineDeniedException;
use App\Models\Cart;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\User;
use App\Pricing\CartPricer;
use App\Repositories\Contracts\CartRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The basket, as the storefront will drive it: one cart per store, quantities
 * that cannot leave their range, items that stop being buyable, and a price
 * read from the catalog every time rather than stored.
 *
 *   php artisan test --testsuite=Smoke
 */
final class CustomerCartSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('cart');

        // 200 rupees a kilo, against the vertical's 1000 bps slab.
        $this->item = $this->makePublishedItem(price: '200');
    }

    public function test_adding_the_same_item_twice_raises_one_line(): void
    {
        $this->addToBasket($this->item, 2);
        $cart = $this->addToBasket($this->item, 3);

        $this->assertCount(1, $cart->lines);
        $this->assertSame(5, (int) $cart->lines->first()->quantity);
        $this->assertSame(1, Cart::query()->count());
    }

    public function test_each_store_gets_its_own_basket(): void
    {
        $rival = $this->makeRivalStore('cart');
        $rivalItem = $this->makeRivalItem($rival);

        // The rival is built pending, and a pending store may not trade.
        $this->giveVerifiedKyc($rival);
        app(ApproveSellerAction::class)->handle($rival, $this->marketplaceAdmin);
        $rival->refresh()->forceFill(['is_published' => true])->save();

        $this->addToBasket($this->item, 1);
        $this->addToBasket($rivalItem, 1);

        $carts = app(CartRepositoryContract::class);

        $this->assertCount(2, $carts->allForCustomer((int) $this->customer->id));
        $this->assertSame(2, $carts->unitsForCustomer((int) $this->customer->id));
    }

    public function test_a_quantity_outside_the_range_is_refused(): void
    {
        $this->expectException(CartLineDeniedException::class);

        $this->addToBasket($this->item, CartLine::MAX_QUANTITY + 1);
    }

    public function test_topping_up_past_the_ceiling_leaves_the_line_alone(): void
    {
        $this->addToBasket($this->item, CartLine::MAX_QUANTITY);

        try {
            $this->addToBasket($this->item, 1);
            $this->fail('A line over the ceiling should have been refused.');
        } catch (CartLineDeniedException) {
            // Expected.
        }

        $this->assertSame(CartLine::MAX_QUANTITY, (int) CartLine::query()->first()->quantity);
    }

    public function test_an_item_the_seller_has_run_out_of_cannot_be_added(): void
    {
        $this->item->update(['is_in_stock' => false]);

        $this->expectException(CartLineDeniedException::class);

        $this->addToBasket($this->item->refresh(), 1);
    }

    public function test_an_item_admin_has_pulled_cannot_be_added(): void
    {
        $this->item->forceFill(['is_stock_blocked' => true])->save();

        $this->expectException(CartLineDeniedException::class);

        $this->addToBasket($this->item->refresh(), 1);
    }

    public function test_a_suspended_store_takes_nothing_new(): void
    {
        $this->store->forceFill(['status' => SellerStatus::Suspended->value])->save();

        $this->expectException(CartLineDeniedException::class);

        $this->addToBasket($this->item->refresh(), 1);
    }

    public function test_changing_a_quantity_goes_through_the_action(): void
    {
        $cart = $this->addToBasket($this->item, 1);
        $line = $cart->lines->first();

        app(UpdateCartLineAction::class)->handle($line, 4);

        $this->assertSame(4, (int) $line->refresh()->quantity);
    }

    public function test_zero_is_not_a_quantity(): void
    {
        $cart = $this->addToBasket($this->item, 1);

        $this->expectException(CartLineDeniedException::class);

        app(UpdateCartLineAction::class)->handle($cart->lines->first(), 0);
    }

    public function test_removing_the_last_line_takes_the_basket_with_it(): void
    {
        $cart = $this->addToBasket($this->item, 1);

        app(RemoveCartLineAction::class)->handle($cart->lines->first());

        $this->assertSame(0, Cart::query()->count());
        $this->assertSame(0, CartLine::query()->count());
    }

    public function test_removing_one_of_two_lines_keeps_the_basket(): void
    {
        $second = $this->makePublishedItem('Half pack', '120');

        $cart = $this->addToBasket($this->item, 1);
        $this->addToBasket($second, 1);

        app(RemoveCartLineAction::class)->handle($cart->lines()->first());

        $this->assertSame(1, Cart::query()->count());
        $this->assertSame(1, CartLine::query()->count());
    }

    public function test_clearing_a_basket_takes_its_lines_with_it(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        app(ClearCartAction::class)->handle($cart);

        $this->assertSame(0, Cart::query()->count());
        $this->assertSame(0, CartLine::query()->count());
    }

    public function test_another_customers_basket_and_lines_are_unreachable(): void
    {
        $cart = $this->addToBasket($this->item, 1);
        $lineId = (int) $cart->lines->first()->id;

        $stranger = User::query()->create([
            'name' => 'Stranger',
            'email' => 'cart-stranger@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);

        $carts = app(CartRepositoryContract::class);

        $this->assertNull($carts->findForCustomer((int) $cart->id, (int) $stranger->id));
        $this->assertNull($carts->findForStore((int) $stranger->id, (int) $this->store->id));
        $this->assertNull($carts->findLineForCustomer($lineId, (int) $stranger->id));
        $this->assertNotNull($carts->findLineForCustomer($lineId, (int) $this->customer->id));
    }

    public function test_the_basket_is_priced_from_the_catalog_not_from_itself(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        $priced = app(CartPricer::class)->price($cart, DeliveryType::Seller);

        $this->assertSame(40000, $priced->itemsTotal->toPaise());
        $this->assertSame(3000, $priced->deliveryFee->toPaise());
        $this->assertSame(43000, $priced->grandTotal->toPaise());
        $this->assertTrue($priced->meetsMinimum());

        // The seller reprices; the basket quotes the new price, not the old one.
        $this->item->update(['price_paise' => 25000]);

        $priced = app(CartPricer::class)->price($cart->refresh(), DeliveryType::Seller);

        $this->assertSame(50000, $priced->itemsTotal->toPaise());
    }

    public function test_an_item_that_stopped_being_sellable_leaves_the_totals(): void
    {
        $second = $this->makePublishedItem('Half pack', '120');

        $cart = $this->addToBasket($this->item, 1);
        $this->addToBasket($second, 1);

        $this->item->update(['is_in_stock' => false]);

        $priced = app(CartPricer::class)->price($cart->refresh(), DeliveryType::Seller);

        $this->assertTrue($priced->hasUnavailableLines());
        $this->assertCount(1, $priced->unavailableLines());
        $this->assertSame('Out of stock', $priced->unavailableLines()[0]->unavailableReason);
        $this->assertSame(12000, $priced->itemsTotal->toPaise());
        $this->assertSame(1, $priced->quantity());
    }

    public function test_pickup_is_never_charged_a_delivery_fee(): void
    {
        $cart = $this->addToBasket($this->item, 1);

        $priced = app(CartPricer::class)->price($cart, DeliveryType::Pickup);

        $this->assertSame(0, $priced->deliveryFee->toPaise());
        $this->assertSame(20000, $priced->grandTotal->toPaise());
    }

    public function test_a_basket_under_the_stores_floor_reports_its_shortfall(): void
    {
        $cheap = $this->makePublishedItem('Single cup', '40');

        $cart = $this->addToBasket($cheap, 1);

        $priced = app(CartPricer::class)->price($cart, DeliveryType::Seller);

        $this->assertFalse($priced->meetsMinimum());
        $this->assertSame(9900, $priced->minOrder->toPaise());
        $this->assertSame(5900, $priced->shortfall()->toPaise());
    }
}
