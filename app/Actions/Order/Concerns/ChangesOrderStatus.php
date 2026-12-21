<?php

declare(strict_types=1);

namespace App\Actions\Order\Concerns;

use App\Actions\Engagement\OpenReviewPromptAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Order;
use App\Models\User;
use App\StateMachine\OrderStateMachine;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The mechanics every order move shares: ask the state machine, stamp the
 * audit columns, save. The decision itself stays in its own Action.
 *
 * This is the only writer of orders.status in the application. The constructor
 * comes from here too, so no Action can be built without the machine.
 */
trait ChangesOrderStatus
{
    public function __construct(private readonly OrderStateMachine $machine) {}

    /** @throws OrderTransitionDeniedException */
    private function applyStatus(
        Order $order,
        OrderStatus $target,
        OrderActor $actor,
        ?User $by = null,
        ?string $reason = null,
    ): Order {
        $this->machine->assert($order->status, $target, $actor);

        return $this->write($order, $target, $actor, $by, $reason);
    }

    /**
     * The status and its history row land together or not at all, so every
     * move — seller, customer, admin, refund — leaves exactly one event.
     */
    private function write(
        Order $order,
        OrderStatus $target,
        OrderActor $actor,
        ?User $by,
        ?string $reason,
    ): Order {
        $now = IstDate::now();
        $from = $order->status;

        DB::transaction(function () use ($order, $target, $actor, $by, $reason, $now, $from): void {
            $order->forceFill([
                'status' => $target->value,
                'status_reason' => $reason,
                'status_changed_at' => $now,
                'status_changed_by' => $by?->id,
                ...$this->stampsFor($order, $target, $now),
            ])->save();

            $order->statusEvents()->create([
                'from_status' => $from?->value,
                'to_status' => $target->value,
                'actor' => $actor->value,
                'reason' => $reason,
                'created_at' => $now,
            ]);

            // Delivered covers a pickup order too: it is the status the hand-over ends in.
            if ($target === OrderStatus::Delivered) {
                app(OpenReviewPromptAction::class)->handle($order);
            }
        });

        return $order->refresh();
    }

    /**
     * placed_at and delivered_at are written once, by the move that earns them.
     *
     * Only once: a payout run reads delivered_at as the settlement date, so no
     * later write may move the day an order was placed or received.
     *
     * @return array<string, mixed>
     */
    private function stampsFor(Order $order, OrderStatus $target, CarbonImmutable $now): array
    {
        return match (true) {
            $target === OrderStatus::Placed && $order->placed_at === null => ['placed_at' => $now],
            $target === OrderStatus::Delivered && $order->delivered_at === null => ['delivered_at' => $now],
            default => [],
        };
    }

    /**
     * Rejection and cancellation both owe the customer an explanation.
     *
     * @throws OrderTransitionDeniedException
     */
    private function requireReason(?string $reason, string $message): string
    {
        $reason = trim((string) $reason);

        if ($reason === '') {
            throw new OrderTransitionDeniedException($message);
        }

        return $reason;
    }
}
