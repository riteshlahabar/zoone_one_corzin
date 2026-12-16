<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\RejectOrderAction;
use App\Actions\Refund\ApproveRefundRequestAction;
use App\Actions\Refund\RequestRefundAction;
use App\Enums\OrderActor;
use App\Enums\RefundReason;
use App\Enums\RefundRequestStatus;
use App\Enums\RefundRequestType;
use App\Support\ReturnStreak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsAReturnHistory;
use Tests\TestCase;

/**
 * What counts as a return in a row (App\Support\ReturnStreak).
 *
 *   php artisan test --testsuite=Smoke --filter=ReturnStreakSmokeTest
 */
final class ReturnStreakSmokeTest extends TestCase
{
    use BuildsAReturnHistory, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['refunds.window_days' => 2]);
        $this->buildOrderFixture('smoke-return-streak');
        $this->item = $this->makePublishedItem();
    }

    public function test_the_notice_starts_at_five_and_states_the_true_number(): void
    {
        $this->assertNull(ReturnStreak::notice(4));
        $this->assertSame('This customer returned their last 5 orders', ReturnStreak::notice(5));
        $this->assertSame('This customer returned their last 8 orders', ReturnStreak::notice(8));
    }

    public function test_a_kept_order_in_between_ends_the_run(): void
    {
        $this->returnsInARow(3, newest: 20);
        $this->deliveredDaysAgo(15, null);
        $this->returnsInARow(2, newest: 10);

        $this->assertSame(2, $this->streak());
    }

    public function test_a_kept_order_still_inside_its_window_is_skipped(): void
    {
        $this->returnsInARow(5);
        $recent = $this->deliveredDaysAgo(1, null);
        $this->assertSame(5, $this->streak());

        // The window closes exactly two days after delivery, and the order counts as kept.
        $recent->forceFill(['delivered_at' => now()->subDays(2)])->saveQuietly();
        $this->assertSame(0, $this->streak());
    }

    public function test_an_open_request_neither_adds_nor_ends_the_run(): void
    {
        $this->returnsInARow(3, newest: 20);
        $this->deliveredDaysAgo(15, RefundRequestStatus::Pending);
        $this->returnsInARow(2, newest: 10);

        $this->assertSame(5, $this->streak());
    }

    public function test_a_rejected_request_is_an_order_the_customer_kept(): void
    {
        $this->returnsInARow(4, newest: 20);
        $this->deliveredDaysAgo(15, RefundRequestStatus::Rejected);
        $this->assertSame(0, $this->streak());

        $this->returnsInARow(1, newest: 10);
        $this->assertSame(1, $this->streak());
    }

    public function test_a_request_resolved_without_a_refund_counts(): void
    {
        $this->returnsInARow(4);
        $this->deliveredDaysAgo(5, RefundRequestStatus::Resolved);

        $this->assertSame(5, $this->streak());
    }

    public function test_orders_that_were_never_delivered_are_ignored(): void
    {
        $this->returnsInARow(5);

        app(CancelOrderAction::class)->handle(
            $this->makePlacedOrder([[$this->item, 1]]), OrderActor::Customer, 'Changed my mind.', $this->customer,
        );
        app(RejectOrderAction::class)->handle($this->makePlacedOrder([[$this->item, 1]]), $this->owner, 'Out of stock today.');

        $this->assertSame(5, $this->streak());
    }

    public function test_returns_at_several_stores_make_one_run_per_customer(): void
    {
        $rival = $this->makeRivalStore('smoke-return-streak');
        $other = $this->makeStrangersOrder()->customer;
        $this->returnsInARow(3, newest: 20, store: $rival);
        $this->returnsInARow(2, newest: 10);
        $this->returnsInARow(1, newest: 10, customer: $other);

        $this->assertSame(
            [$this->customer->id => 5, $other->id => 1, 999999 => 0],
            app(ReturnStreak::class)->forCustomers([$this->customer->id, $other->id, 999999]),
        );
    }

    /** The same answer when the return goes through the real request and approval. */
    public function test_a_return_made_through_the_real_actions_counts(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);

        $request = app(RequestRefundAction::class)->handle(
            $order->refresh(), $this->customer, RefundRequestType::ReturnRefund, RefundReason::SizeFit,
            $order->lines()->pluck('quantity', 'id')->all(), 'Does not fit at all.',
        );
        $this->assertSame(0, $this->streak());

        app(ApproveRefundRequestAction::class)->handle($request, $order->grandTotal(), $this->marketplaceAdmin);
        $this->assertSame(1, $this->streak());
    }

    private function streak(): int
    {
        return app(ReturnStreak::class)->forCustomer((int) $this->customer->id);
    }
}
