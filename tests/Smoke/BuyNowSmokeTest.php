<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Cart\SelectCartLinesAction;
use App\Enums\UserRole;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Customer\Checkout\Livewire\CheckoutPage;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * "Buy Now" buys only that one item, like any shop: checkout opens for its
 * cart line alone, and the rest of the cart and its ticks stay as they were.
 *
 *   php artisan test --filter=BuyNowSmokeTest
 */
final class BuyNowSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    private Item $rice;

    private Item $salt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('buy-now');

        // ₹200, ₹100 and ₹150 at Smoke Kitchen, which charges ₹30 to deliver.
        $this->item = $this->makePublishedItem(price: '200');
        $this->rice = $this->makePublishedItem('Rice bag', '100');
        $this->salt = $this->makePublishedItem('Salt', '150');
        $this->makeAddress();
    }

    public function test_buy_now_orders_only_that_item_and_leaves_the_cart_alone(): void
    {
        // Rice ticked, Salt unticked, both already in the cart.
        $this->addToBasket($this->rice, 1);
        $this->addToBasket($this->salt, 1);
        app(SelectCartLinesAction::class)->line($this->lineOf($this->salt), false);

        Livewire::actingAs($this->customer)->test(ItemDetail::class, ['id' => $this->item->id])
            ->call('buyNow')
            ->assertRedirect(route('customer.checkout', ['buy' => $this->lineOf($this->item)->id]));

        $this->buyNowPage($this->item)
            ->assertSee('only this item is ordered')
            ->assertSee('Family pack')->assertDontSee('Rice bag')->assertDontSee('Salt')
            ->assertSee('₹230.00')
            ->call('placeOrder');

        $order = Order::query()->sole();
        $this->assertSame(23000, (int) $order->grand_total_paise);
        $this->assertSame(['Family pack'], $order->lines()->pluck('item_name')->all());

        // Only the bought item left; the other ticks are exactly as before.
        $this->assertSame(
            ['Rice bag' => true, 'Salt' => false],
            CartLine::query()->with('item')->get()->mapWithKeys(fn (CartLine $l): array => [$l->item->name => $l->selected])->sortKeys()->all(),
        );
    }

    public function test_an_unticked_cart_does_not_stop_buy_now(): void
    {
        $cart = $this->addToBasket($this->rice, 1);
        $this->addToBasket($this->item, 1);
        app(SelectCartLinesAction::class)->basket($cart, false);

        // Buy Now on a line that is itself unticked still buys just it.
        $this->buyNowPage($this->rice)->assertSee('Rice bag')->call('placeOrder');

        $this->assertSame(13000, (int) Order::query()->sole()->grand_total_paise);
        $this->assertFalse($this->lineOf($this->item)->selected);
    }

    public function test_a_buy_now_link_for_a_line_already_ordered_buys_nothing(): void
    {
        $this->addToBasket($this->item, 1);
        $this->addToBasket($this->rice, 1);
        $lineId = (int) $this->lineOf($this->item)->id;

        $this->buyNowPage($this->item)->call('placeOrder');

        Livewire::withQueryParams(['buy' => (string) $lineId])->actingAs($this->customer)->test(CheckoutPage::class)
            ->assertSee('That item is no longer in your cart')
            ->call('placeOrder')
            ->assertSee('That item is no longer in your cart');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, CartLine::query()->count());
    }

    /** Another account's line id finds nothing, and the ticked cart is not ordered instead. */
    public function test_another_customers_line_cannot_be_bought(): void
    {
        $theirs = $this->addToBasket($this->item, 1, $this->stranger())->lines->sole();
        $this->addToBasket($this->rice, 1);

        Livewire::withQueryParams(['buy' => (string) $theirs->id])->actingAs($this->customer)->test(CheckoutPage::class)
            ->assertSee('There is nothing to check out')
            ->call('placeOrder');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(2, CartLine::query()->count());
    }

    public function test_a_quantity_changed_after_the_page_opened_is_refused_once(): void
    {
        $this->addToBasket($this->item, 1);

        $screen = $this->buyNowPage($this->item);
        $this->lineOf($this->item)->update(['quantity' => 2]);

        $screen->call('placeOrder')->assertSee('Your cart changed since this page opened');
        $this->assertSame(0, Order::query()->count());

        $screen->call('placeOrder');
        $this->assertSame(43000, (int) Order::query()->sole()->grand_total_paise);
    }

    public function test_the_buy_now_line_cannot_be_changed_by_the_browser(): void
    {
        $this->addToBasket($this->item, 1);
        $this->addToBasket($this->rice, 1);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        $this->buyNowPage($this->item)->set('buyLineId', (int) $this->lineOf($this->rice)->id);
    }

    private function buyNowPage(Item $item): Testable
    {
        return Livewire::withQueryParams(['buy' => (string) $this->lineOf($item)->id])
            ->actingAs($this->customer)
            ->test(CheckoutPage::class);
    }

    private function lineOf(Item $item): CartLine
    {
        return CartLine::query()->where('item_id', $item->id)->sole();
    }

    private function stranger(): User
    {
        return User::query()->create([
            'name' => 'Stranger', 'email' => 'buy-now-stranger@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer->value, 'is_active' => true,
        ]);
    }
}
