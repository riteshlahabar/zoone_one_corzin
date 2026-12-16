<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Refund\RejectRefundRequestAction;
use App\Actions\Refund\ResolveRefundRequestAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Item;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Smoke\Concerns\ReadsSentRefunds;
use Tests\Smoke\Concerns\RefundsProducts;
use Tests\TestCase;

/**
 * Owner's decision (16-12-2026): after one product of an order is refunded,
 * another product of it may be refunded later. What may be asked, what is
 * sent through the gateway, and that it can never be more than was paid.
 *
 *   php artisan test --filter=SeveralRefunds
 */
final class SeveralRefundsSmokeTest extends TestCase
{
    use ReadsSentRefunds;
    use RefreshDatabase;
    use RefundsProducts;

    private Item $rice;

    private Item $dal;

    protected function setUp(): void
    {
        parent::setUp();

        config(['refunds.window_days' => 2]);
        $this->buildOrderFixture('several-refunds');
        $this->rice = $this->makePublishedItem('Basmati rice', '200');
        $this->dal = $this->makePublishedItem('Toor dal', '200');
        $this->fakeRazorpay();
    }

    public function test_one_product_then_the_other_ends_the_order_with_its_delivery_fee(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'TWO');
        [$rice, $dal] = $order->lines->all();

        $first = $this->approve($this->askFor($order, [$rice->id => 1]));
        $payment = $order->payments()->sole();
        $this->assertSame([OrderStatus::Delivered, PaymentStatus::Paid], [$order->refresh()->status, $payment->status]);
        $this->assertSame($first->gateway_refund_id, $payment->gateway_refund_id);

        $second = $this->approve($this->askFor($order, [$dal->id => 1]));
        $this->assertSame([20000, 23000], [$first->approved_paise, $second->approved_paise]);
        $this->assertSame([OrderStatus::Refunded, PaymentStatus::Refunded], [$order->refresh()->status, $order->payments()->sole()->status]);
        $this->assertSame((int) $order->grand_total_paise, $order->refundedAmount()->toPaise());
        $this->assertNotNull($second->refunded_at);
        $this->assertNotSame($first->gateway_refund_id, $second->gateway_refund_id);
        $this->assertSame([0, 0], [$this->wallet()->balance->toPaise(), $this->wallet()->onHold->toPaise()]);
        $this->assertSame(2, $this->refundEntries($order));
        $this->assertSame([20000, 23000], $this->sentAmounts());
    }

    public function test_one_of_three_then_the_rest_with_coupon_and_odd_paise_adds_up_exactly(): void
    {
        $rice = $this->makePublishedItem('Odd rice', '199.99');
        // 3 × ₹199.99 − ₹10.00 = ₹589.97, and ₹200.00 − ₹0.01 = ₹199.99.
        $order = $this->deliveredWith([[$rice, 3, 1000], [$this->dal, 1, 1]], gstBps: 500, paidWith: 'ODD');
        [$three, $one] = [$order->lines->firstWhere('item_id', $rice->id), $order->lines->firstWhere('item_id', $this->dal->id)];

        $amounts = [];
        foreach ([[$three->id => 1], [$three->id => 1], [$one->id => 1], [$three->id => 1]] as $picked) {
            $request = $this->askFor($order->refresh(), $picked);
            $asked = $request->requestedAmount()->toPaise();
            $amounts[] = $this->approve($request)->approved_paise;
            $this->assertSame($asked, $request->refresh()->load('lines')->requestedAmount()->toPaise(), 'What was shown is what is refunded.');
        }

        // ₹196.65, ₹196.66 and ₹196.66 make ₹589.97; the last carries the ₹30 delivery fee.
        $this->assertSame([19665, 19666, 19999, 19666 + 3000], $amounts);
        $this->assertSame((int) $order->grand_total_paise, array_sum($amounts));
        $this->assertSame($amounts, $this->sentAmounts());
        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
        $this->assertSame(0, $this->wallet()->balance->toPaise());
    }

    public function test_equal_amounts_twice_are_two_refunds_with_their_own_keys(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3], [$this->dal, 1]], paidWith: 'EQUAL');
        $line = $order->lines->first();
        $this->approve($this->askFor($order, [$line->id => 1]));
        $this->approve($this->askFor($order->refresh(), [$line->id => 1]));

        $this->assertSame([20000, 20000], $this->sentAmounts());
        $this->assertCount(2, array_unique($this->sentKeys()));
        foreach ($this->sentKeys() as $key) {
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{10,}$/', $key);
        }
        Http::assertNotSent(fn (Request $r): bool => isset($r['receipt']));
        $this->assertSame(40000, $order->refresh()->refundedAmount()->toPaise());
    }

    public function test_three_stores_on_one_payment_stay_apart(): void
    {
        $stores = [$this->store, $this->anotherStore('Second Shop'), $this->anotherStore('Third Shop')];
        $orders = array_map(fn ($store): Order => $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], $store, paidWith: 'SHARED'), $stores);

        foreach ([0, 1, 1] as $turn => $i) {
            $line = $orders[$i]->lines[$turn === 2 ? 1 : 0];
            $this->approve($this->askFor($orders[$i]->refresh(), [$line->id => 1]));
        }

        $this->assertCount(3, array_unique($this->sentKeys()));
        $this->assertSame([20000, 20000, 23000], $this->sentAmounts());
        $this->assertSame([20000, 43000, 0], array_map(fn (Order $o): int => $o->refresh()->refundedAmount()->toPaise(), $orders));
        $this->assertSame([OrderStatus::Delivered, OrderStatus::Refunded, OrderStatus::Delivered], array_map(fn (Order $o) => $o->status, $orders));
        $this->assertSame((int) $orders[2]->seller_payout_paise, $this->wallet($stores[2])->onHold->toPaise());
    }

    public function test_a_cash_order_returns_commission_request_by_request(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3], [$this->dal, 1]]);
        [$rice, $dal] = $order->lines->all();
        $this->assertSame((int) $order->commission_total_paise, $this->wallet()->dues()->toPaise());

        foreach ([[$rice->id => 1], [$rice->id => 2], [$dal->id => 1]] as $picked) {
            $this->assertNull($this->approve($this->askFor($order->refresh(), $picked))->refunded_at);
        }

        Http::assertNothingSent();
        $this->assertSame(0, $this->wallet()->dues()->toPaise());
        $this->assertSame([OrderStatus::Refunded, (int) $order->grand_total_paise], [$order->refresh()->status, $order->refundedAmount()->toPaise()]);
    }

    public function test_only_one_open_request_and_only_what_is_left(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3], [$this->dal, 1]], paidWith: 'LEFT');
        $foreign = $this->deliveredWith([[$this->dal, 5]], $this->anotherStore('Second Shop'))->lines->first();
        [$rice, $dal] = $order->lines->all();

        $first = $this->askFor($order, [$rice->id => 2]);
        $this->assertRefused(fn () => $this->askFor($order, [$dal->id => 1]), 'still waiting');
        $this->approve($first);

        foreach ([[$rice->id => 2], [$rice->id => 0], [$rice->id => -1], [$rice->id => '1.5'], [$foreign->id => 1], [$dal->id => 2], [$rice->id => 1, '0'.$rice->id => 1]] as $picked) {
            $this->assertRefused(fn () => $this->askFor($order->refresh(), $picked), 'more than can still be requested');
        }

        $this->approve($this->askFor($order->refresh(), [$rice->id => 1]));
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
        $this->assertSame(60000, $order->refundedAmount()->toPaise());
        $this->travel(3)->days();
        $this->assertRefused(fn () => $this->askFor($order->refresh(), [$dal->id => 1]), 'window closed');
    }

    /** A rejected product stays closed whole; a replaced quantity is used up; the rest stays open. */
    public function test_rejected_and_replaced_products_stay_closed_and_keep_the_delivery_fee(): void
    {
        $ghee = $this->makePublishedItem('Ghee', '200');
        $order = $this->deliveredWith([[$this->rice, 2], [$this->dal, 1], [$ghee, 1]], paidWith: 'REJECT');
        [$rice, $dal, $tin] = $order->lines->all();

        app(RejectRefundRequestAction::class)->handle($this->askFor($order, [$rice->id => 1]), $this->marketplaceAdmin, 'Looks fine.');
        $this->assertRefused(fn () => $this->askFor($order->refresh(), [$rice->id => 1]), 'more than can still be requested');

        $replaced = $this->askFor($order->refresh(), [$dal->id => 1]);
        $replaced->forceFill(['request_type' => 'replacement'])->save();
        app(ResolveRefundRequestAction::class)->handle($replaced, $this->marketplaceAdmin, 'Sent a new pack.');

        $this->assertSame(20000, $this->approve($this->askFor($order->refresh(), [$tin->id => 1]))->approved_paise);
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
        $this->assertRefused(fn () => $this->askFor($order->refresh(), [$tin->id => 1]), 'No product of this order is left');
    }
}
