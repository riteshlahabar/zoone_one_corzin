<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Order\Livewire\IncomingOrders;
use Modules\Seller\Order\Livewire\OrderDetail;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * The phone a seller sees on an order. Reported 09-12-2026: the queues showed
 * "—" and the detail header "no phone on file" although the customer had
 * typed a delivery phone at checkout (orders.delivery_phone).
 *
 *   php artisan test --filter=SellerOrderContactSmokeTest
 */
final class SellerOrderContactSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-order-contact');
    }

    public function test_the_checkout_phone_is_shown_on_the_queue_and_the_detail(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        Livewire::actingAs($this->owner)->test(IncomingOrders::class)
            ->assertSee('9900110044');

        Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('9900110044')
            ->assertDontSee('no phone on file');
    }

    public function test_the_queue_searches_the_checkout_phone(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        Livewire::actingAs($this->owner)->test(IncomingOrders::class)
            ->set('search', '110044')
            ->assertSee($order->order_number)
            ->set('search', '5555500000')
            ->assertDontSee($order->order_number);
    }

    /** A pickup order may carry no delivery phone: fall back to the profile. */
    public function test_the_profile_phone_is_the_fallback(): void
    {
        $order = $this->orderWithoutDeliveryPhone();
        $this->customer->forceFill(['phone' => '9811122233'])->save();

        Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('9811122233');

        Livewire::actingAs($this->owner)->test(IncomingOrders::class)
            ->assertSee('9811122233');
    }

    public function test_with_no_phone_at_all_the_screen_says_so(): void
    {
        $order = $this->orderWithoutDeliveryPhone();

        Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('no phone on file');
    }

    private function orderWithoutDeliveryPhone(): Order
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        $order->forceFill(['delivery_phone' => null])->save();

        return $order;
    }
}
