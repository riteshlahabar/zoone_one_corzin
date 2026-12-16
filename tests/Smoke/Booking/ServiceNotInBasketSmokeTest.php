<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Cart\AddToCartAction;
use App\Enums\DeliveryType;
use App\Exceptions\CartLineDeniedException;
use App\Models\Cart;
use App\Models\CartLine;
use App\Models\RecentlyViewedItem;
use App\Pricing\CartPricer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Search\Livewire\SearchResults;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * A service is booked with a date on its own page, never bought from a basket.
 *
 *   php artisan test --filter=ServiceNotInBasketSmokeTest
 */
final class ServiceNotInBasketSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('service-basket');
    }

    public function test_the_product_address_of_a_service_opens_its_service_page(): void
    {
        $this->actingAs($this->customer)->get(route('customer.item', ['id' => $this->service->id]))
            ->assertRedirect(route('customer.services.show', ['id' => $this->service->id]));
        $this->assertSame(0, RecentlyViewedItem::query()->count());

        $this->get(route('customer.services.show', ['id' => $this->service->id]))->assertOk()->assertSee('Deep Home Cleaning');
    }

    public function test_neither_a_service_nor_its_package_goes_in_a_basket(): void
    {
        foreach ([$this->service, $this->basic] as $item) {
            try {
                app(AddToCartAction::class)->handle($this->customer, $item->fresh(), 1);
                $this->fail('A service was put in the basket.');
            } catch (CartLineDeniedException $e) {
                $this->assertStringContainsString('Book it from its service page', $e->getMessage());
            }
        }

        // The button of the listing card, called by hand.
        Livewire::actingAs($this->customer)->test(SearchResults::class)->call('addToCart', (int) $this->service->id);

        $this->assertSame(0, CartLine::query()->count());
    }

    /** Put there before services were refused: it cannot be ordered, only removed. */
    public function test_a_service_already_in_a_basket_cannot_be_checked_out(): void
    {
        $cart = Cart::query()->create(['customer_id' => $this->customer->id, 'seller_id' => $this->store->id]);
        $cart->lines()->create(['item_id' => $this->service->id, 'quantity' => 1]);

        $priced = app(CartPricer::class)->price($cart->fresh(), DeliveryType::Seller);

        $this->assertTrue($priced->hasUnavailableLines());
        $this->assertTrue($priced->itemsTotal->isZero());
        $this->actingAs($this->customer)->get(route('customer.cart'))->assertOk()->assertSee('book it from its service page');
    }
}
