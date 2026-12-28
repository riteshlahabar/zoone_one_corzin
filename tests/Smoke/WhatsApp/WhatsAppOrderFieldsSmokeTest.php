<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
use App\Actions\Order\MarkOrderPlacedAction;
use App\Actions\Order\MarkOrderReadyAction;
use App\Actions\Order\MarkOrderRefundedAction;
use App\Actions\Order\RejectOrderAction;
use App\Actions\Order\StartPreparingOrderAction;
use App\Enums\DeliveryType;
use App\Enums\OrderActor;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderStatusEvent;
use App\Models\Payment;
use App\Models\WhatsAppMessage;
use App\Support\BusinessName;
use App\WhatsApp\Hooks\OrderMessages;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\Smoke\WhatsApp\Concerns\FillsEveryField;
use Tests\TestCase;

/**
 * Every field of every order message, filled from a real order.
 *
 *   php artisan test --filter=WhatsAppOrderFieldsSmokeTest
 */
final class WhatsAppOrderFieldsSmokeTest extends TestCase
{
    use BuildsAnOrder;
    use FakesWhatsAppEngine;
    use FillsEveryField;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        $this->buildOrderFixture('wa-fields');
    }

    public function test_the_seller_is_told_who_ordered(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 2]]);

        $this->assertSame(
            "New order {$order->order_number} from Smoke Customer. Total \u{20B9}430.00. Open it here: "
            .rtrim((string) config('app.url'), '/').'/seller/orders/'.$order->id,
            WhatsAppMessage::query()->where('message_type', 'seller_new_order')->sole()->body,
        );
    }

    public function test_every_field_of_every_order_message_is_filled(): void
    {
        $this->writeEveryField();
        $order = $this->order([[$this->makePublishedItem('Rice'), 2], [$this->makePublishedItem('Oil 1 kg'), 1]], Payment::COD);

        $this->assertSame([
            'customer_name' => 'Smoke Customer',
            'customer_mobile' => '9900110044',
            'shop_name' => 'Smoke Kitchen',
            'shop_mobile' => '9900110022',
            'order_no' => $order->order_number,
            'amount' => $order->grandTotal()->format(),
            'items' => '2 x Rice 1 kg, 1 x Oil 1 kg',
            'payment_type' => 'Cash on delivery',
            'delivery_type' => 'Delivery',
            'delivery_address' => '14 Market Lane, Pune, 411001',
            'link' => rtrim((string) config('app.url'), '/').'/seller/orders/'.$order->id,
        ], $this->sent(MessageType::SellerNewOrder));

        foreach ([AcceptOrderAction::class, StartPreparingOrderAction::class, MarkOrderReadyAction::class, DispatchOrderAction::class, DeliverOrderAction::class] as $step) {
            $order = app($step)->handle($order, $this->owner);
        }

        app(MarkOrderRefundedAction::class)->handle($order);

        app(RejectOrderAction::class)->handle($this->order([[$this->makePublishedItem('Dal'), 1]], 'razorpay'), $this->owner, 'Out of stock');
        $rejected = $this->sent(MessageType::OrderRejected);
        $this->assertSame(['Out of stock', 'the shop', 'Paid online'], [$rejected['reason'], $rejected['cancelled_by'], $rejected['payment_type']]);

        app(CancelOrderAction::class)->handle($this->order([[$this->makePublishedItem('Atta'), 1]], Payment::COD), OrderActor::Admin, 'Shop closed', $this->marketplaceAdmin);
        $this->assertSame(BusinessName::current(), $this->sent(MessageType::OrderCancelled)['cancelled_by']);
        $this->assertSame(BusinessName::current(), $this->sent(MessageType::SellerOrderCancelled)['cancelled_by']);

        $pickup = $this->order([[$this->makePublishedItem('Salt'), 1]], Payment::COD, DeliveryType::Pickup);
        $this->assertSame(
            ['Smoke Customer', 'not given', 'Cash at pickup', 'Self Pickup', 'Self Pickup, no address needed'],
            array_values(array_intersect_key($this->sent(MessageType::SellerNewOrder), array_flip(['customer_name', 'customer_mobile', 'payment_type', 'delivery_type', 'delivery_address']))),
        );

        foreach ([AcceptOrderAction::class, StartPreparingOrderAction::class, MarkOrderReadyAction::class] as $step) {
            $pickup = app($step)->handle($pickup, $this->owner);
        }

        $this->assertArrayNotHasKey('delivery_address', $this->sent(MessageType::OrderReadyForPickup));
        $this->assertEveryMessageWasFilled(MessageType::ORDER);
    }

    public function test_a_customer_without_a_name_and_an_order_without_its_details_still_read_well(): void
    {
        $order = $this->makeOrder([[$this->makePublishedItem(), 1]]);
        $this->customer->forceFill(['name' => ''])->save();
        $order->forceFill(['delivery_name' => null])->save();
        $order->lines()->delete();
        app(MarkOrderPlacedAction::class)->handle($order);

        $bodies = WhatsAppMessage::query()->orderBy('id')->pluck('body');
        $this->assertStringStartsWith("Hi there, your order {$order->order_number} at Smoke Kitchen is placed.", $bodies[0]);
        $this->assertStringStartsWith("New order {$order->order_number} from a customer. Total", $bodies[1]);

        $this->writeEveryField();
        $this->order([], null);
        $sent = $this->sent(MessageType::SellerNewOrder);
        $this->assertSame(['not given', 'not given'], [$sent['items'], $sent['payment_type']]);
    }

    public function test_a_long_basket_and_address_are_shortened_and_cost_no_extra_queries(): void
    {
        $this->writeEveryField();
        $names = ['Basmati', 'Groundnut oil', 'Toor dal', 'Whole wheat atta', 'Iodised salt', 'Jaggery'];
        $basket = array_map(fn (string $name): array => [$this->makePublishedItem($name.' from the family farm at the foot of the hills'), 1], $names);
        $big = $this->makeOrder($basket);
        $big->forceFill(['delivery_address_line' => str_repeat('Long Lane ', 25)])->save();
        app(MarkOrderPlacedAction::class)->handle($big);

        $sent = $this->sent(MessageType::SellerNewOrder);
        $this->assertStringStartsWith('1 x Basmati from the family farm at the foot… 1 kg, 1 x Groundnut', $sent['items']);
        $this->assertMatchesRegularExpression('/ and \d more$/', $sent['items']);
        $this->assertStringEndsWith('…, Pune, 411001', $sent['delivery_address']);
        $this->assertStringEndsWith('/seller/orders/'.$big->id, $sent['link']);

        $small = $this->makePlacedOrder([$basket[0]]);
        $this->assertSame($this->queriesFor($small), $this->queriesFor($big), 'the same number for one line and for six');
    }

    private function queriesFor(Order $order): int
    {
        WhatsAppMessage::query()->delete();
        $event = OrderStatusEvent::query()->where('order_id', $order->id)->latest('id')->firstOrFail();
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(OrderMessages::class)->forEvent($event);
        DB::disableQueryLog();
        $this->assertSame(2, WhatsAppMessage::query()->count());

        return count(DB::getQueryLog());
    }

    /** @param  list<array{0: Item, 1: int}>  $lines */
    private function order(array $lines, ?string $gateway, DeliveryType $delivery = DeliveryType::Seller): Order
    {
        $order = $this->makeOrder($lines);

        if ($delivery === DeliveryType::Pickup) {
            $order->forceFill([
                'delivery_type' => $delivery->value, 'delivery_name' => null, 'delivery_phone' => null,
                'delivery_address_line' => null, 'delivery_city' => null, 'delivery_pincode' => null,
            ])->save();
        }

        if ($gateway !== null) {
            Payment::query()->create(['order_id' => $order->id, 'gateway' => $gateway, 'amount_paise' => (int) $order->grand_total_paise]);
        }

        return app(MarkOrderPlacedAction::class)->handle($order->refresh());
    }
}
