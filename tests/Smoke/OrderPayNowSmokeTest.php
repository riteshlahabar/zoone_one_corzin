<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Payment\CancelUnpaidAction;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Gateways\SimulatedGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The order's own page offers the payment its list row does, and only while
 * the order can still be paid.
 *
 *   php artisan test --filter=OrderPayNowSmokeTest
 */
final class OrderPayNowSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildBasketFixture('pay-now');
        config(['payment.driver' => SimulatedGateway::KEY]);
        $this->app->forgetInstance(PaymentGateway::class);
    }

    public function test_an_unpaid_online_order_has_pay_now_on_its_page_and_in_the_list(): void
    {
        $pages = $this->pagesOfAnOrderPaidBy(PlaceOrderData::ONLINE);
        $link = 'href="'.route('customer.pay', ['reference' => 'CHK-PAYNOW']).'"';

        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertSee($link, false)->assertSee('Pay now');
        }

        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        app(CancelUnpaidAction::class)->run();

        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertDontSee('Pay now');
        }
    }

    public function test_a_cash_order_has_nothing_to_pay_now(): void
    {
        foreach ($this->pagesOfAnOrderPaidBy(PlaceOrderData::COD) as $page) {
            $this->get($page)->assertOk()->assertDontSee('Pay now');
        }
    }

    /** @return list<string> the order's page and the order list, as the customer sees them */
    private function pagesOfAnOrderPaidBy(string $method): array
    {
        $cart = $this->addToBasket($this->makePublishedItem(), 1);
        $order = app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($cart->refresh(), $this->makeAddress())->paidBy($method, 'CHK-PAYNOW'),
        );
        $this->actingAs($this->customer);

        return [route('customer.order', ['id' => $order->id]), route('customer.orders')];
    }
}
