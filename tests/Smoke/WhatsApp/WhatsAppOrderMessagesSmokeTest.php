<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
use App\Actions\Order\MarkOrderPlacedAction;
use App\Actions\Order\MarkOrderReadyAction;
use App\Actions\Order\RejectOrderAction;
use App\Actions\Order\StartPreparingOrderAction;
use App\Enums\OrderActor;
use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * Order status changes queue the right WhatsApp message for the right person,
 * once, inside the order's own transaction.
 *
 *   php artisan test --filter=WhatsAppOrderMessagesSmokeTest
 */
final class WhatsAppOrderMessagesSmokeTest extends TestCase
{
    use BuildsAnOrder;
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        $this->buildOrderFixture('wa-order');
    }

    public function test_placing_tells_the_customer_and_the_seller_with_the_right_text(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 2]]);

        $customer = WhatsAppMessage::query()->where('audience', 'customer')->sole();
        $seller = WhatsAppMessage::query()->where('audience', 'seller')->sole();

        $this->assertSame(MessageType::OrderPlaced->value, $customer->message_type);
        $this->assertSame('919900110044', $customer->phone, 'the number typed at checkout, as 91 + 10 digits');
        $this->assertStringContainsString($order->order_number, $customer->body);
        $this->assertStringContainsString('Smoke Kitchen', $customer->body);
        $this->assertStringContainsString($order->grandTotal()->format(), $customer->body);
        $this->assertStringContainsString(rtrim((string) config('app.url'), '/').'/orders/'.$order->id, $customer->body);
        $this->assertStringNotContainsString('{', $customer->body);

        $this->assertSame(MessageType::SellerNewOrder->value, $seller->message_type);
        $this->assertSame('919900110022', $seller->phone, "the store's phone");
        $this->assertSame(WhatsAppMessage::PENDING, $seller->status);
    }

    public function test_each_step_sends_once_and_nobody_hears_about_their_own_cancel(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        $order = app(AcceptOrderAction::class)->handle($order, $this->owner);
        $order = app(StartPreparingOrderAction::class)->handle($order, $this->owner);
        $order = app(MarkOrderReadyAction::class)->handle($order, $this->owner);
        $order = app(DispatchOrderAction::class)->handle($order, $this->owner);
        app(DeliverOrderAction::class)->handle($order, $this->owner);

        $this->assertSame([
            'order_placed', 'seller_new_order', 'order_accepted', 'order_out_for_delivery', 'order_delivered',
        ], $this->queuedTypes(), 'preparing and ready (for a delivery order) send nothing');
        $this->assertStringContainsString('/account/reviews', WhatsAppMessage::query()->latest('id')->first()->body);

        $second = $this->makePlacedOrder([[$this->makePublishedItem('Second'), 1]]);
        WhatsAppMessage::query()->delete();
        app(CancelOrderAction::class)->handle($second, OrderActor::Customer, 'Ordered twice', $this->customer);

        $this->assertSame(['seller_order_cancelled'], $this->queuedTypes());
        $this->assertStringContainsString('the customer', WhatsAppMessage::query()->sole()->body);
        $this->assertStringContainsString('Ordered twice', WhatsAppMessage::query()->sole()->body);
    }

    public function test_a_rejection_reaches_the_customer_with_the_reason(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        app(RejectOrderAction::class)->handle($order, $this->owner, 'Out of stock today');

        $row = WhatsAppMessage::query()->where('message_type', 'order_rejected')->sole();
        $this->assertStringContainsString('Out of stock today', $row->body);
    }

    public function test_an_unpaid_order_cancelled_sends_nothing(): void
    {
        $order = $this->makeOrder([[$this->makePublishedItem(), 1]]);
        app(CancelOrderAction::class)->handle($order, OrderActor::System, 'Not paid within 30 minutes.');

        $this->assertSame([], $this->queuedTypes());
    }

    public function test_a_switched_off_message_is_not_queued_and_edited_text_is_used(): void
    {
        $settings = app(WhatsAppMessageSettingRepositoryContract::class);
        $settings->save(MessageType::SellerNewOrder, false, null);
        $settings->save(MessageType::OrderPlaced, true, 'Order {order_no} placed, thanks {name}!');

        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $this->assertSame(['order_placed'], $this->queuedTypes());
        $this->assertSame("Order {$order->order_number} placed, thanks Smoke Customer!", WhatsAppMessage::query()->sole()->body);
    }

    /** Texts an admin saved before the fields got clear names: {name} was whoever reads it. */
    public function test_a_text_saved_with_the_old_names_sends_the_same(): void
    {
        $settings = app(WhatsAppMessageSettingRepositoryContract::class);
        $settings->save(MessageType::OrderPlaced, true, 'Hi {name}, {shop} has {order_no} for {amount}.');
        $settings->save(MessageType::SellerNewOrder, true, 'Dear {name}, order {order_no} at {shop}.');
        $settings->save(MessageType::SellerOrderCancelled, true, '{name} / {shop}: {order_no} stopped by {by}, {reason}.');

        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 2]]);
        $number = $order->order_number;
        app(CancelOrderAction::class)->handle($order, OrderActor::Customer, 'Ordered twice', $this->customer);

        $this->assertSame([
            "Hi Smoke Customer, Smoke Kitchen has {$number} for \u{20B9}430.00.",
            "Dear Smoke Kitchen, order {$number} at Smoke Kitchen.",
            "Smoke Kitchen / Smoke Kitchen: {$number} stopped by the customer, Ordered twice.",
        ], WhatsAppMessage::query()->orderBy('id')->pluck('body')->all());
    }

    public function test_a_rolled_back_order_leaves_no_message(): void
    {
        $order = $this->makeOrder([[$this->makePublishedItem(), 1]]);

        try {
            DB::transaction(function () use ($order): void {
                app(MarkOrderPlacedAction::class)->handle($order);

                throw new RuntimeException('payment step failed');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, WhatsAppMessage::query()->count());
    }

    public function test_nothing_is_queued_while_whatsapp_is_not_set_up(): void
    {
        config(['services.whatsapp.base_url' => '']);
        $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $this->assertSame(0, WhatsAppMessage::query()->count());
    }

    public function test_a_customer_with_no_number_is_logged_as_skipped(): void
    {
        $order = $this->makeOrder([[$this->makePublishedItem(), 1]]);
        $order->forceFill(['delivery_phone' => null])->save();
        app(MarkOrderPlacedAction::class)->handle($order);

        $row = WhatsAppMessage::query()->where('audience', 'customer')->sole();
        $this->assertSame(WhatsAppMessage::SKIPPED, $row->status);
        $this->assertNull($row->phone);
        $this->assertSame('No mobile number', $row->error);
    }
}
