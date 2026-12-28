<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Models\WhatsAppMessage;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Payment\Gateways\SimulatedGateway;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\Smoke\WhatsApp\Concerns\FillsEveryField;
use Tests\TestCase;

/**
 * A basket through the real checkout: the lines, the address and how it is
 * paid are already written when the messages are queued.
 *
 *   php artisan test --filter=WhatsAppCheckoutFieldsSmokeTest
 */
final class WhatsAppCheckoutFieldsSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use FakesWhatsAppEngine;
    use FillsEveryField;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        $this->buildBasketFixture('wa-checkout');
        $this->writeEveryField();
    }

    public function test_a_cash_order_says_its_items_address_and_payment(): void
    {
        $cart = $this->addToBasket($this->makePublishedItem('Rice'), 3);
        $order = app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->makeAddress()));

        foreach ([MessageType::OrderPlaced, MessageType::SellerNewOrder] as $type) {
            $sent = $this->sent($type);
            $this->assertSame(['3 x Rice 1 kg', 'Cash on delivery', 'Delivery'], [$sent['items'], $sent['payment_type'], $sent['delivery_type']]);
            $this->assertSame([$order->delivery_name, $order->deliveryAddress()], [$sent['customer_name'], $sent['delivery_address']]);
        }
    }

    public function test_an_online_order_says_so_once_paid(): void
    {
        config(['payment.driver' => SimulatedGateway::KEY]);
        $this->app->forgetInstance(PaymentGateway::class);
        $cart = $this->addToBasket($this->makePublishedItem('Rice'), 1);
        app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($cart->refresh(), $this->makeAddress())->paidBy(PlaceOrderData::ONLINE, 'CHK-WAFIELDS'),
        );
        $this->assertSame(0, WhatsAppMessage::query()->count(), 'nothing while unpaid');

        $gatewayOrder = (string) app(StartCheckoutPaymentAction::class)->forOrders('CHK-WAFIELDS', $this->customer->id)->first()->gateway_order_id;
        $paid = SimulatedGateway::paymentFor($gatewayOrder);
        app(ConfirmCheckoutPaymentAction::class)->fromCheckout(new GatewayCallback($gatewayOrder, $paid['payment_id'], $paid['signature']));

        $this->assertSame('Paid online', $this->sent(MessageType::OrderPlaced)['payment_type']);
        $this->assertSame('Paid online', $this->sent(MessageType::SellerNewOrder)['payment_type']);
    }
}
