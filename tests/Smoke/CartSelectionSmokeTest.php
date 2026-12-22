<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Cart\Livewire\CartPage;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The tick boxes on the cart: only ticked products are priced, counted for a
 * store's minimum, and sent to checkout. The tick is stored on the line, so it
 * survives a refresh, and every id is scoped to the signed-in customer.
 *
 * Checking out a part of the cart is CheckoutSelectionSmokeTest.
 *
 *   php artisan test --filter=CartSelectionSmokeTest
 */
final class CartSelectionSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    private Item $rice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('cart-select');

        // ₹200 and ₹100; the store's delivery is ₹30 and its floor ₹99.
        $this->item = $this->makePublishedItem(price: '200');
        $this->rice = $this->makePublishedItem('Rice bag', '100');
    }

    public function test_added_lines_are_ticked_and_an_untick_is_remembered(): void
    {
        $this->addToBasket($this->item, 2);
        $this->addToBasket($this->rice, 1);
        $rice = $this->lineOf($this->rice);

        $this->assertTrue($rice->selected);

        Livewire::actingAs($this->customer)->test(CartPage::class)
            ->assertSee('₹530.00')
            ->call('pickLine', $rice->id, false)
            ->assertSee('Items total (2 ticked)')
            ->assertSee('₹430.00')
            ->assertDontSee('₹530.00');

        $this->assertFalse($rice->refresh()->selected);

        // A fresh visit reads the same ticks from the database.
        Livewire::actingAs($this->customer)->test(CartPage::class)
            ->assertSee('Items total (2 ticked)')
            ->assertSee('₹430.00')
            ->assertSee('1 of 2 products ticked');
    }

    public function test_adding_an_unticked_item_again_ticks_it(): void
    {
        $this->addToBasket($this->item, 1);
        $line = $this->lineOf($this->item);
        $line->update(['selected' => false]);

        $this->addToBasket($this->item, 1);

        $this->assertTrue($line->refresh()->selected);
        $this->assertSame(2, $line->quantity);
    }

    public function test_a_store_with_nothing_ticked_has_no_fee_and_checkout_waits(): void
    {
        $cart = $this->addToBasket($this->item, 1);
        $this->addToBasket($this->rice, 1);

        Livewire::actingAs($this->customer)->test(CartPage::class)
            ->call('pickBasket', $cart->id, false)
            ->assertSee('so it is left out of this')
            ->assertSee('Tick the products you want to buy.')
            ->assertSee('Items total (0 ticked)')
            ->assertDontSee('href="'.route('customer.checkout').'"', false)
            ->assertSeeHtml('<b>—</b>');

        $this->assertSame(0, CartLine::query()->where('selected', true)->count());
        $this->assertSame(2, CartLine::query()->count(), 'Unticked products stay in the cart.');

        Livewire::actingAs($this->customer)->test(CartPage::class)
            ->call('pickBasket', $cart->id, true)
            ->assertSee('href="'.route('customer.checkout').'"', false)
            ->assertSee('₹330.00');
    }

    public function test_the_minimum_order_counts_only_ticked_products(): void
    {
        $this->addToBasket($this->item, 1);
        $cheap = $this->makePublishedItem('Salt', '50');
        $this->addToBasket($cheap, 1);

        Livewire::actingAs($this->customer)->test(CartPage::class)
            ->call('pickLine', $this->lineOf($this->item)->id, false)
            ->assertSee('Your ticked products from '.$this->store->store_name.' come to')
            ->assertSee('Not ready for checkout');
    }

    public function test_an_unticked_unavailable_item_does_not_block_checkout(): void
    {
        $this->addToBasket($this->item, 1);
        $this->addToBasket($this->rice, 1);
        $this->item->update(['is_in_stock' => false]);

        $screen = Livewire::actingAs($this->customer)->test(CartPage::class)
            ->assertSee('Not ready for checkout');

        $screen->call('pickLine', $this->lineOf($this->item)->id, false)
            ->assertSee('href="'.route('customer.checkout').'"', false)
            ->assertSee('₹130.00');
    }

    /** Another account's line or basket id is a 404 and changes nothing. */
    public function test_another_customers_ticks_cannot_be_changed(): void
    {
        $theirs = $this->addToBasket($this->item, 1, $this->stranger());
        $theirLine = $theirs->lines->sole();

        Livewire::actingAs($this->customer)->test(CartPage::class)
            ->call('pickLine', $theirLine->id, false)
            ->assertNotFound();

        Livewire::actingAs($this->customer)->test(CartPage::class)
            ->call('pickBasket', $theirs->id, false)
            ->assertNotFound();

        $this->assertTrue($theirLine->refresh()->selected);
    }

    private function lineOf(Item $item): CartLine
    {
        return CartLine::query()->where('item_id', $item->id)->sole();
    }

    private function stranger(): User
    {
        return User::query()->create([
            'name' => 'Stranger',
            'email' => 'cart-select-stranger@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);
    }
}
