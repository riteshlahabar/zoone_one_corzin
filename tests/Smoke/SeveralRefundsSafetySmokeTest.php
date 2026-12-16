<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Refund\RejectRefundRequestAction;
use App\Enums\RefundRequestStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\SellerLedgerEntry;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\Smoke\Concerns\ReadsSentRefunds;
use Tests\Smoke\Concerns\RefundsProducts;
use Tests\TestCase;

/**
 * Owner's decision (16-12-2026): after one product of an order is refunded,
 * another product of it may be refunded later. When something goes wrong: a
 * refusing gateway, a failed save, two admins at once, altered rows.
 *
 *   php artisan test --filter=SeveralRefunds
 */
final class SeveralRefundsSafetySmokeTest extends TestCase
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

    public function test_a_failed_second_refund_is_retried_with_its_own_key(): void
    {
        $order = $this->deliveredWith([[$this->rice, 2], [$this->dal, 1]], paidWith: 'RETRY');
        $line = $order->lines->first();
        $this->approve($this->askFor($order, [$line->id => 1]));
        $firstKey = $this->sentKeys()[0];

        $this->fakeRazorpay(Http::sequence()
            ->push(['error' => ['description' => 'Your balance is low']], 400)
            ->push(['id' => 'rfnd_SECOND', 'amount' => 20000]));
        $second = $this->askFor($order->refresh(), [$line->id => 1]);
        $this->assertRefused(fn () => $this->approve($second), 'Your balance is low');
        $this->assertSame(20000, $order->refresh()->refundedAmount()->toPaise());
        $this->assertSame(1, $this->refundEntries($order));

        $this->approve($second);
        $this->assertCount(1, array_unique($this->sentKeys()));
        $this->assertNotSame($firstKey, $this->sentKeys()[0]);
        $this->assertSame(40000, $order->refresh()->refundedAmount()->toPaise());
    }

    /** The money left and our own save failed: it can only be finished, and nothing is sent again. */
    public function test_a_refund_sent_but_not_saved_is_finished_without_sending_again(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'CRASH');
        $request = $this->askFor($order, [$order->lines->first()->id => 1]);
        $broken = true;
        SellerLedgerEntry::creating(function () use (&$broken): void {
            $broken ? throw new RuntimeException('The disk is full.') : null;
        });

        try {
            $this->approve($request);
            $this->fail('The save must fail.');
        } catch (RuntimeException $e) {
            $this->assertSame('The disk is full.', $e->getMessage());
        }

        $this->assertTrue($request->refresh()->isSentButNotRecorded());
        $this->assertRefused(fn () => app(RejectRefundRequestAction::class)->handle($request, $this->marketplaceAdmin, 'Not today.'), 'already sent');

        $broken = false;
        $this->assertSame(RefundRequestStatus::Approved, $this->approve($request)->status);
        Http::assertSentCount(1);
        $this->assertSame(20000, $order->refresh()->refundedAmount()->toPaise());
    }

    public function test_two_admins_at_once_on_the_second_request_refund_it_once(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'ADMINS');
        $this->approve($this->askFor($order, [$order->lines[0]->id => 1]));
        $second = $this->askFor($order->refresh(), [$order->lines[1]->id => 1]);

        $this->fakeRazorpay(function () use ($second) {
            $this->assertRefused(fn () => $this->approve($second), 'being processed');

            return Http::response(['id' => 'rfnd_ONCE', 'amount' => 23000]);
        });
        $this->approve($second);
        $this->assertRefused(fn () => $this->approve($second), 'already been decided');

        Http::assertSentCount(1);
        $this->assertSame(2, $this->refundEntries($order));
    }

    public function test_never_more_than_the_order_or_its_payment_row(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'CAP');
        $first = $this->approve($this->askFor($order, [$order->lines[0]->id => 1]));
        $second = $this->askFor($order->refresh(), [$order->lines[1]->id => 1]);

        Payment::query()->where('order_id', $order->id)->update(['amount' => '429.99']);
        $this->assertRefused(fn () => $this->approve($second), 'already refunded');

        // A row changed behind our back: the order's own total still holds.
        Payment::query()->where('order_id', $order->id)->update(['amount' => '900.00']);
        RefundRequest::query()->whereKey($first->id)->update(['approved_amount' => '200.01']);
        $this->assertRefused(fn () => $this->approve($second), 'more than the customer paid');

        Http::assertSentCount(1);
        $this->assertTrue($second->refresh()->isPending());
    }

    public function test_the_database_still_refuses_a_second_sale_entry_and_a_second_entry_per_request(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'KEYS');
        $this->approve($this->askFor($order, [$order->lines[0]->id => 1]));

        foreach (['order_earning', 'refund'] as $type) {
            $row = (array) DB::table('seller_ledger_entries')->where('type', $type)->first();
            unset($row['id']);
            try {
                DB::transaction(fn () => DB::table('seller_ledger_entries')->insert($row));
                $this->fail("A second {$type} entry was accepted.");
            } catch (UniqueConstraintViolationException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
