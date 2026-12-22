<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Enums\BusinessType;
use App\Exceptions\CartLineDeniedException;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Customer\Checkout\Livewire\CheckoutPage;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * What a customer meets once a shop pauses a product or dish: it is gone from
 * every list through the one public gate, its page opens only to say it is
 * not available, and nothing can buy it, until the shop switches it back on.
 *
 *   php artisan test --filter=PausedItemStorefrontSmokeTest
 */
final class PausedItemStorefrontSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('paused');
        $this->item = $this->makePublishedItem('Copper Kettle', '249');
        $this->makePublishedItem('Brass Lamp', '99');
        $this->makeAddress();
    }

    public function test_a_paused_item_leaves_every_list_and_comes_back_on_resume(): void
    {
        $this->pause(true);

        foreach ($this->listPages() as $page) {
            $this->get($page)->assertOk()->assertDontSee('Copper Kettle');
        }

        $this->pause(false);

        foreach ($this->listPages() as $page) {
            $this->get($page)->assertOk()->assertSee('Copper Kettle');
        }
    }

    public function test_its_page_says_not_available_and_refuses_add_to_cart_and_buy_now(): void
    {
        $this->pause(true);

        $this->actingAs($this->customer)->get(route('customer.item', ['id' => $this->item->id]))
            ->assertOk()
            ->assertSee('Not available right now')
            ->assertDontSee('Add to Cart');

        Livewire::actingAs($this->customer)->test(ItemDetail::class, ['id' => $this->item->id])
            ->call('addToCart')->assertSee('Paused by the shop')
            ->call('buyNow')->assertNoRedirect()->assertSee('Paused by the shop');

        $this->assertSame(0, CartLine::query()->count());
        $this->expectException(CartLineDeniedException::class);
        app(AddToCartAction::class)->handle($this->customer, $this->item->refresh(), 1);
    }

    public function test_a_cart_line_stays_but_checkout_and_buy_now_refuse_it(): void
    {
        $this->addToBasket($this->item);
        $line = CartLine::query()->sole();
        $this->pause(true);

        $this->actingAs($this->customer)->get(route('customer.cart'))
            ->assertOk()->assertSee('Copper Kettle')->assertSee('Paused by the shop');

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)->call('placeOrder');
        Livewire::withQueryParams(['buy' => (string) $line->id])->actingAs($this->customer)
            ->test(CheckoutPage::class)->assertSee('Paused by the shop')->call('placeOrder');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, CartLine::query()->count());

        $this->pause(false);
        Livewire::actingAs($this->customer)->test(CheckoutPage::class)->call('placeOrder');
        $this->assertSame(1, Order::query()->count());
    }

    /** A dish (Food shop): its options follow the paused dish, even one added later. */
    public function test_a_paused_dish_and_its_options_cannot_be_bought(): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();
        $this->pause(true);
        $half = app(SaveItemVariantAction::class)->handle($this->item->refresh(), VariantData::fromArray([
            'label' => 'Half', 'price_rupees' => '149', 'is_in_stock' => true,
        ]));

        $this->assertFalse($half->refresh()->isSellable());
        $this->assertSame(Item::PAUSED_REASON, $half->unavailableReason());
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()->assertDontSee('Copper Kettle');
    }

    /** Through the seller's own switch, as the shop presses it. */
    private function pause(bool $paused): void
    {
        if ($this->item->refresh()->is_paused !== $paused) {
            Livewire::actingAs($this->owner)->test(ItemList::class)->call('togglePause', $this->item->id);
        }

        $this->assertSame($paused, $this->item->refresh()->is_paused);
        auth()->logout();
    }

    /** @return list<string> */
    private function listPages(): array
    {
        return [
            route('customer.home'),
            route('customer.catalog', ['category' => 'biryani']),
            route('customer.search', ['q' => 'Copper']),
            route('customer.store', ['id' => $this->store->id]),
        ];
    }
}
