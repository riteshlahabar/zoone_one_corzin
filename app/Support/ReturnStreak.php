<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\RefundRequestStatus;
use App\Repositories\Contracts\CustomerReturnRepositoryContract;
use Illuminate\Support\Carbon;

/**
 * How many delivered store orders in a row a customer has returned, and when
 * a seller is told. The one definition, read by the seller and admin screens.
 *
 * Delivered orders of every store are read newest delivery first:
 *  - an accepted return (request approved, or resolved by a replacement or a
 *    resent item) adds one;
 *  - an order with a request still awaiting a decision is skipped;
 *  - an order still inside its return window is skipped;
 *  - an order kept past its window, a rejected request included, ends the run.
 *
 * It informs and nothing more: no order is refused or delayed because of it.
 */
final class ReturnStreak
{
    /** Returns in a row from which a seller sees the notice. */
    public const NOTICE_AT = 5;

    /** Decisions that went the customer's way. */
    public const ACCEPTED = [RefundRequestStatus::Approved, RefundRequestStatus::Resolved];

    public function __construct(
        private readonly CustomerReturnRepositoryContract $returns,
        private readonly RefundWindow $window,
    ) {}

    public function forCustomer(int $customerId): int
    {
        return $this->forCustomers([$customerId])[$customerId];
    }

    /**
     * One query however many customers are asked about.
     *
     * @param  list<int>  $customerIds
     * @return array<int, int> customer id => returns in a row
     */
    public function forCustomers(array $customerIds): array
    {
        $streaks = array_fill_keys($customerIds, 0);

        if ($customerIds === []) {
            return $streaks;
        }

        $windowClosed = $this->window->deliveredBefore();
        $ended = [];

        foreach ($this->returns->deliveredOutcomes($customerIds) as $order) {
            $customerId = (int) $order->customer_id;

            if (isset($ended[$customerId])) {
                continue;
            }

            if ($order->return_accepted) {
                $streaks[$customerId]++;
            } elseif (! $order->return_open
                && $order->status === OrderStatus::Delivered->value
                && Carbon::parse($order->delivered_at)->lessThanOrEqualTo($windowClosed)) {
                $ended[$customerId] = true;
            }
        }

        return $streaks;
    }

    /** What the seller reads: the number and nothing else. Null below the threshold. */
    public static function notice(int $streak): ?string
    {
        return $streak >= self::NOTICE_AT
            ? "This customer returned their last {$streak} orders"
            : null;
    }
}
