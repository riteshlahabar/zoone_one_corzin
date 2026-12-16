<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Refund\RejectRefundRequestAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundRequestStatus;
use App\Exceptions\PaymentFailedException;
use App\Exceptions\RefundBlockedException;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequestLine;
use App\Models\SellerLedgerEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Admin\Refund\Livewire\RefundRequestReview;
use Modules\Customer\Order\Livewire\OrderReturns;
use Tests\Smoke\Concerns\RefundsProducts;
use Tests\TestCase;

/**
 * Owner's rule (16-12-2026): refunds work product by product. Only the
 * damaged product is refunded, for all that was paid for it; the other
 * products, orders and stores are untouched. Deciding, sending the money once
 * and refusing everything else. Figures are ProductRefundMoneySmokeTest's.
 *
 *   php artisan test --filter=ProductRefund
 */
final class ProductRefundSmokeTest extends TestCase
{
    use RefreshDatabase;
    use RefundsProducts;

    private Item $rice;

    private Item $dal;

    protected function setUp(): void
    {
        parent::setUp();

        config(['refunds.window_days' => 2]);
        $this->buildOrderFixture('product-refund');
        $this->rice = $this->makePublishedItem('Basmati rice', '200');
        $this->dal = $this->makePublishedItem('Toor dal', '150');
        $this->fakeRazorpay();
    }

    public function test_three_stores_one_payment_only_the_damaged_product_is_refunded(): void
    {
        $stores = [$this->store, $this->anotherStore('Second Shop'), $this->anotherStore('Third Shop')];
        $orders = array_map(fn ($store): Order => $this->deliveredWith([[$this->rice, 1], [$this->dal, 2]], $store, paidWith: 'SHARED'), $stores);
        $held = array_map(fn ($store): int => $this->wallet($store)->onHold->toPaise(), $stores);

        $line = $orders[1]->lines->firstWhere('item_id', $this->rice->id);
        $this->approve($this->askFor($orders[1], [$line->id => 1]));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/payments/pay_SHARED/refund')
            && $r['amount'] === 20000 && strlen($r->header('X-Refund-Idempotency')[0]) >= 10);

        foreach ($orders as $i => $order) {
            $payment = $order->payments()->sole();
            $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
            $this->assertSame(PaymentStatus::Paid, $payment->status);
            $this->assertSame($i === 1, $payment->isPartRefunded());
            $this->assertSame($i === 1 ? 20000 : 0, $order->refundedAmount()->toPaise());
            $share = $i === 1 ? 20000 - (int) $line->commission_paise : 0;
            $this->assertSame($held[$i] - $share, $this->wallet($stores[$i])->onHold->toPaise());
            $this->assertSame(0, $this->wallet($stores[$i])->released()->toPaise());
        }
    }

    public function test_every_product_refunded_makes_the_order_refunded_with_its_delivery_fee(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 2]], paidWith: 'WHOLE');
        $this->approve($this->askFor($order, $order->lines->pluck('quantity', 'id')->all()));

        Http::assertSent(fn (Request $r): bool => $r['amount'] === 53000);
        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $order->payments()->sole()->status);
        $this->assertSame(0, $this->wallet()->balance->toPaise());
        $this->assertSame(0, $this->wallet()->onHold->toPaise());
    }

    /**
     * One request per order is a database rule today (refund_requests.order_id
     * is unique), so the second product cannot be asked for afterwards. It is
     * refused with a message and nothing moves.
     */
    public function test_a_second_product_later_is_refused_while_an_order_takes_one_request(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 2]], paidWith: 'TWICE');
        [$first, $second] = $order->lines->all();
        $this->approve($this->askFor($order, [$first->id => 1]));

        try {
            $this->askFor($order->refresh(), [$second->id => 1]);
            $this->fail('An order takes one request.');
        } catch (RefundBlockedException $e) {
            $this->assertStringContainsString('already been requested', $e->getMessage());
        }

        Http::assertSentCount(1);
        $this->assertSame(20000, $order->refresh()->refundedAmount()->toPaise());
    }

    public function test_a_double_click_and_a_second_admin_refund_once(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'ONCE');
        $request = $this->askFor($order, [$order->lines->first()->id => 1]);
        $blocked = 0;

        // While the gateway is being called, a second approval and a rejection arrive.
        $this->fakeRazorpay(function () use ($request, &$blocked) {
            foreach ([fn () => $this->approve($request), fn () => app(RejectRefundRequestAction::class)->handle($request, $this->marketplaceAdmin, 'No, thanks.')] as $late) {
                try {
                    $late();
                } catch (RefundBlockedException $e) {
                    $blocked += (int) str_contains($e->getMessage(), 'being processed');
                }
            }

            return Http::response(['id' => 'rfnd_ONCE', 'amount' => 20000]);
        });
        $this->approve($request);
        $this->assertSame(2, $blocked);

        try {
            $this->approve($request);
            $this->fail('Already decided.');
        } catch (RefundBlockedException) {
        }

        Http::assertSentCount(1);
        $this->assertSame('rfnd_ONCE', $order->payments()->sole()->gateway_refund_id);
        $this->assertSame(1, SellerLedgerEntry::query()->where('order_id', $order->id)->where('type', 'refund')->count());
    }

    public function test_a_gateway_failure_changes_nothing_and_the_retry_uses_the_same_key(): void
    {
        $this->fakeRazorpay(Http::sequence()
            ->push(['error' => ['description' => 'Your balance is low']], 400)
            ->push(['id' => 'rfnd_RETRY', 'amount' => 20000]));
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'RETRY');
        $request = $this->askFor($order, [$order->lines->first()->id => 1]);

        $screen = Livewire::actingAs($this->marketplaceAdmin)->test(RefundRequestReview::class, ['id' => $request->id])
            ->assertSee('Approving refunds ₹200.00')->assertSee('the order stays Delivered')->assertDontSee('only a full refund')
            ->call('openMode', 'approve')->call('approve')
            ->assertHasErrors('refund')->assertSee('You can approve it again')->assertNoRedirect();

        $this->assertTrue($request->refresh()->isPending());
        $this->assertNull($order->payments()->sole()->refunded_at);
        $this->assertSame(0, SellerLedgerEntry::query()->where('type', 'refund')->count());

        $screen->call('approve')->assertHasNoErrors()->assertRedirect();
        $this->assertSame(RefundRequestStatus::Approved, $request->refresh()->status);

        $keys = Http::recorded()->map(fn (array $pair): string => $pair[0]->header('X-Refund-Idempotency')[0]);
        $this->assertCount(2, $keys);
        $this->assertCount(1, $keys->unique());
    }

    public function test_a_repeated_or_refund_webhook_changes_nothing(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'HOOK');
        $this->approve($this->askFor($order, [$order->lines->first()->id => 1]));
        $before = [$order->refresh()->getAttributes(), $order->payments()->sole()->getAttributes(), SellerLedgerEntry::query()->count()];

        foreach (['payment.captured', 'payment.captured', 'refund.processed'] as $event) {
            $body = json_encode(['event' => $event, 'payload' => ['payment' => ['entity' => [
                'id' => 'pay_HOOK', 'order_id' => 'order_HOOK', 'amount' => (int) $order->grand_total_paise, 'notes' => ['kind' => 'checkout'],
            ]]]]);
            $this->call('POST', '/seller/razorpay/webhook', [], [], [], [
                'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'refund-hook'),
            ], $body)->assertOk();
        }

        $this->assertSame($before, [$order->refresh()->getAttributes(), $order->payments()->sole()->getAttributes(), SellerLedgerEntry::query()->count()]);
        Http::assertSentCount(1);
    }

    public function test_more_than_was_paid_is_never_sent(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'OVER');
        $request = $this->askFor($order, [$order->lines->first()->id => 1]);

        // The payment holds less than the product cost: refused before the gateway.
        Payment::query()->where('order_id', $order->id)->update(['amount' => '199.99']);
        $this->assertRefused(fn () => $this->approve($request), PaymentFailedException::class);

        // Already refunded once.
        Payment::query()->where('order_id', $order->id)->update(['amount' => '380.00', 'refunded_at' => now()]);
        $this->assertRefused(fn () => $this->approve($request), PaymentFailedException::class);

        Http::assertNothingSent();
        $this->assertTrue($request->refresh()->isPending());
    }

    public function test_tampered_lines_and_quantities_are_refused(): void
    {
        $order = $this->deliveredWith([[$this->rice, 2], [$this->dal, 1]], paidWith: 'TAMPER');
        $foreign = $this->deliveredWith([[$this->dal, 5]], $this->anotherStore('Second Shop'))->lines->first();
        $own = $order->lines->first();

        foreach ([[$foreign->id => 1], [$own->id => 3], [$own->id => 0], [$own->id => -1], [$own->id => '1.5']] as $picked) {
            $this->assertRefused(fn () => $this->askFor($order, $picked), RefundBlockedException::class);
        }

        Livewire::actingAs($this->customer)->test(OrderReturns::class, ['id' => $order->id])
            ->set("include.{$foreign->id}", true)->set('reason', 'damaged')->set('note', 'Not my product at all.')
            ->call('submit');
        $this->assertNull($order->refundRequest()->first());

        // Rows changed behind the request's back are checked again at approval.
        $request = $this->askFor($order, [$own->id => 1]);
        foreach ([['order_line_id' => $foreign->id], ['order_line_id' => $own->id, 'qty' => 9]] as $change) {
            RefundRequestLine::query()->where('refund_request_id', $request->id)->update($change);
            $this->assertRefused(fn () => $this->approve($request), RefundBlockedException::class);
        }

        Http::assertNothingSent();
    }

    public function test_a_cash_order_follows_the_same_rule_and_stock_stays_out(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3], [$this->dal, 1]]);
        $line = $order->lines->first();
        Item::query()->whereKey($this->rice->id)->update(['stock_qty' => 7]);
        $dues = $this->wallet()->dues()->toPaise();

        Livewire::actingAs($this->marketplaceAdmin)->test(RefundRequestReview::class, ['id' => $this->askFor($order, [$line->id => 2])->id])
            ->assertSee('you hand the money back yourself')
            ->call('openMode', 'approve')->assertSee('It cannot be changed')->call('approve')->assertHasNoErrors();

        Http::assertNothingSent();
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
        $this->assertSame(40000, $order->refundedAmount()->toPaise());
        $this->assertSame(intdiv((int) $line->commission_paise * 2, 3), $dues - $this->wallet()->dues()->toPaise());
        $this->assertSame(7, (int) $this->rice->refresh()->stock_qty);
        $this->assertFalse(Cache::lock('refund-request:'.$order->refundRequest->id)->get() === false, 'The lock is released.');
    }

    private function assertRefused(callable $attempt, string $exception): void
    {
        try {
            $attempt();
            $this->fail('Expected a refusal.');
        } catch (RefundBlockedException|PaymentFailedException $e) {
            $this->assertInstanceOf($exception, $e, $e->getMessage());
        }
    }
}
