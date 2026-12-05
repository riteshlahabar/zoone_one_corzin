<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\StateMachine\OrderStateMachine;
use App\StateMachine\TransitionTable;
use Tests\TestCase;

/**
 * Smoke cover for the order rules. No database: the machine reasons about
 * statuses only, so these run in milliseconds.
 *
 *   php artisan test --testsuite=Smoke
 */
final class OrderStateMachineTest extends TestCase
{
    private OrderStateMachine $machine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->machine = new OrderStateMachine;
    }

    public function test_the_table_defines_every_status(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->assertArrayHasKey(
                $status->value,
                TransitionTable::all(),
                "{$status->value} is missing from the transition table.",
            );
        }
    }

    public function test_a_seller_walks_an_order_from_placed_to_delivered(): void
    {
        $path = [
            OrderStatus::Placed,
            OrderStatus::Accepted,
            OrderStatus::Preparing,
            OrderStatus::Ready,
            OrderStatus::Dispatched,
            OrderStatus::Delivered,
        ];

        for ($i = 0; $i < count($path) - 1; $i++) {
            $this->machine->assert($path[$i], $path[$i + 1], OrderActor::Seller);
        }

        $this->assertTrue(OrderStatus::Delivered->isTerminal());
    }

    public function test_capture_is_a_webhook_not_a_screen(): void
    {
        $this->machine->assert(
            OrderStatus::PendingPayment,
            OrderStatus::Placed,
            OrderActor::System,
        );

        $this->expectException(OrderTransitionDeniedException::class);

        $this->machine->assert(
            OrderStatus::PendingPayment,
            OrderStatus::Placed,
            OrderActor::Seller,
        );
    }

    public function test_a_seller_may_not_cancel(): void
    {
        $this->expectException(OrderTransitionDeniedException::class);

        $this->machine->assert(
            OrderStatus::Placed,
            OrderStatus::Cancelled,
            OrderActor::Seller,
        );
    }

    public function test_a_customer_may_not_accept(): void
    {
        $this->expectException(OrderTransitionDeniedException::class);

        $this->machine->assert(
            OrderStatus::Placed,
            OrderStatus::Accepted,
            OrderActor::Customer,
        );
    }

    public function test_the_cancel_window_closes_at_dispatched(): void
    {
        $open = [
            OrderStatus::Placed,
            OrderStatus::Accepted,
            OrderStatus::Preparing,
            OrderStatus::Ready,
        ];

        foreach ($open as $status) {
            $this->assertTrue(
                $this->machine->allows($status, OrderStatus::Cancelled, OrderActor::Customer),
                "A customer should be able to cancel at {$status->value}.",
            );
        }

        $this->assertFalse($this->machine->allows(
            OrderStatus::Dispatched,
            OrderStatus::Cancelled,
            OrderActor::Customer,
        ));
    }

    public function test_terminal_statuses_have_no_exit(): void
    {
        $this->assertTrue(OrderStatus::Delivered->isTerminal());
        $this->assertTrue(OrderStatus::Refunded->isTerminal());

        $this->assertFalse(OrderStatus::Rejected->isTerminal());
        $this->assertFalse(OrderStatus::Cancelled->isTerminal());
    }

    public function test_a_dead_order_refunds_then_stops(): void
    {
        foreach ([OrderStatus::Rejected, OrderStatus::Cancelled] as $status) {
            $this->machine->assert($status, OrderStatus::Refunded, OrderActor::System);
        }

        $this->assertSame([], OrderStatus::Refunded->allowedTransitions());
    }

    public function test_only_a_delivered_order_is_payout_eligible(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->assertSame(
                $status === OrderStatus::Delivered,
                $status->isPayoutEligible(),
                "{$status->value} payout eligibility is wrong.",
            );
        }
    }

    public function test_stock_releases_only_when_the_order_dies(): void
    {
        $this->assertTrue($this->machine->releasesStock(OrderStatus::Rejected));
        $this->assertTrue($this->machine->releasesStock(OrderStatus::Cancelled));
        $this->assertFalse($this->machine->releasesStock(OrderStatus::Delivered));
    }

    public function test_no_refund_is_owed_before_money_was_captured(): void
    {
        $this->assertFalse($this->machine->owesRefund(
            OrderStatus::PendingPayment,
            OrderStatus::Cancelled,
        ));

        $this->assertTrue($this->machine->owesRefund(
            OrderStatus::Ready,
            OrderStatus::Cancelled,
        ));
    }

    public function test_a_forced_change_insists_on_a_reason(): void
    {
        $this->assertSame(
            'Customer called support',
            $this->machine->force(
                OrderStatus::Placed,
                OrderStatus::Delivered,
                '  Customer called support  ',
            ),
        );

        $this->expectException(OrderTransitionDeniedException::class);

        $this->machine->force(OrderStatus::Placed, OrderStatus::Delivered, '   ');
    }

    public function test_force_refuses_a_no_op(): void
    {
        $this->expectException(OrderTransitionDeniedException::class);

        $this->machine->force(OrderStatus::Placed, OrderStatus::Placed, 'why not');
    }

    public function test_the_seller_queue_offers_accept_and_reject(): void
    {
        $this->assertSame(
            [OrderStatus::Accepted, OrderStatus::Rejected],
            $this->machine->next(OrderStatus::Placed, OrderActor::Seller),
        );
    }

    public function test_every_status_has_a_label_and_a_colour(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->assertNotSame('', $status->label());
            $this->assertNotSame('', $status->colour());
        }

        $this->assertCount(count(OrderStatus::cases()), OrderStatus::options());
    }
}
