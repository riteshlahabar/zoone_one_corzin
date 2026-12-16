<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\StateMachine\TransitionTable;

/**
 * Where an order sits in its lifecycle. The legal moves live in TransitionTable,
 * not here, so the table stays the one place a transition is defined.
 */
enum OrderStatus: string
{
    use HasOptions;

    case PendingPayment = 'pending_payment';

    case Placed = 'placed';

    case Accepted = 'accepted';

    case Preparing = 'preparing';

    case Ready = 'ready';

    case Dispatched = 'dispatched';

    case Delivered = 'delivered';

    case Rejected = 'rejected';

    case Cancelled = 'cancelled';

    case Refunded = 'refunded';

    /** A pickup order is never dispatched: the same step is the store handing it over. */
    public function label(?DeliveryType $fulfilment = null): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending payment',
            self::Placed => 'Placed',
            self::Accepted => 'Accepted',
            self::Preparing => 'Preparing',
            self::Ready => 'Ready',
            self::Dispatched => $fulfilment === DeliveryType::Pickup ? 'Handed over' : 'Dispatched',
            self::Delivered => 'Delivered',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }

    /** Cuba badge class, so status colour is defined once. */
    public function colour(): string
    {
        return match ($this) {
            self::PendingPayment => 'warning',
            self::Placed, self::Ready, self::Dispatched => 'info',
            self::Accepted, self::Preparing => 'primary',
            self::Delivered => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'secondary',
            self::Refunded => 'dark',
        };
    }

    /** Nothing moves out of a terminal status. Delivered is not: a refund request can still end it. */
    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /** Payout may only count an order the customer has actually received. */
    public function isPayoutEligible(): bool
    {
        return $this->commissionStage() === CommissionStage::Earned;
    }

    /** Point 79. Null before payment: such an order was never placed. */
    public function commissionStage(): ?CommissionStage
    {
        return match ($this) {
            self::PendingPayment => null,
            self::Placed, self::Accepted, self::Preparing, self::Ready, self::Dispatched => CommissionStage::Estimated,
            self::Delivered => CommissionStage::Earned,
            self::Rejected, self::Cancelled, self::Refunded => CommissionStage::NotEarned,
        };
    }

    /**
     * Finished from the store's point of view, however it finished. Wider than
     * isTerminal(), which Rejected and Cancelled fail because the refund job
     * still has a move to make — but a seller has nothing left to do on either.
     *
     * This is the one definition of what the Completed queue holds: the
     * repository query and the screen's outcome filter both read it, so the
     * filter can never offer a status the tab does not contain.
     */
    public function isSettled(): bool
    {
        return in_array($this, [
            self::Delivered,
            self::Rejected,
            self::Cancelled,
            self::Refunded,
        ], true);
    }

    /** True once the seller is committed and stock is no longer reservable. */
    public function isLive(): bool
    {
        return in_array($this, [
            self::Accepted,
            self::Preparing,
            self::Ready,
            self::Dispatched,
        ], true);
    }

    /** @return list<string> The settled statuses, for a whereIn(). */
    public static function settledValues(): array
    {
        return array_values(array_map(
            fn (self $status): string => $status->value,
            array_filter(self::cases(), fn (self $status): bool => $status->isSettled()),
        ));
    }

    /** @return array<string, string> value => label, for the Completed filter. */
    public static function settledOptions(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            if ($status->isSettled()) {
                $options[$status->value] = $status->label();
            }
        }

        return $options;
    }

    /** @return list<self> Same contract as SellerStatus::allowedTransitions(). */
    public function allowedTransitions(): array
    {
        return TransitionTable::targetsFrom($this);
    }
}
