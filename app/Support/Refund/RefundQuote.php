<?php

declare(strict_types=1);

namespace App\Support\Refund;

use App\Exceptions\RefundBlockedException;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\RefundRequest;
use App\Support\Money;

/**
 * What approving a refund request gives back, worked out from the order and
 * never from anything typed: the customer's money, the commission and the
 * store's share of it.
 *
 * Only the requested products count. When they are the last of the order, or
 * all of it at once, the rest of the order's own totals goes back: the
 * delivery fee returns and the refunds add up to exactly what was paid.
 */
final readonly class RefundQuote
{
    /** @param  list<RefundedLine>  $lines */
    private function __construct(
        public array $lines,
        /** With what was refunded before, nothing of the order is left. */
        public bool $wholeOrder,
        public Money $amount,
        public Money $commission,
        public Money $storeShare,
        public Money $deliveryFee,
    ) {}

    /** @throws RefundBlockedException a stored line that is not on this order, or too many of it */
    public static function for(Order $order, RefundRequest $request): self
    {
        return self::forQuantities(
            $order,
            RefundableProducts::quantitiesIn($request, $order),
            $order->refundedQuantities($request),
        );
    }

    /**
     * @param  array<int, int>  $quantities  order line id => quantity
     * @param  array<int, int>  $already  the same, for what was refunded before
     *
     * @throws RefundBlockedException
     */
    public static function forQuantities(Order $order, array $quantities, array $already = []): self
    {
        $ordered = $order->lines->keyBy('id');
        $lines = [];

        foreach ($quantities as $lineId => $qty) {
            /** @var OrderLine|null $line */
            $line = $ordered->get($lineId);
            $before = $already[$lineId] ?? 0;

            if ($line === null || $qty < 1 || $before + $qty > (int) $line->quantity) {
                throw RefundBlockedException::invalidItem();
            }

            $lines[] = RefundedLine::of($line, (int) $qty, $before);
        }

        $nothingLeft = $ordered->every(
            fn (OrderLine $line): bool => ($already[$line->id] ?? 0) + ($quantities[$line->id] ?? 0) >= (int) $line->quantity,
        );

        return $nothingLeft
            ? self::rest($order, $lines, $already === [] ? null : self::forQuantities($order, $already))
            : self::part($lines);
    }

    public function line(OrderLine $line): ?RefundedLine
    {
        foreach ($this->lines as $refunded) {
            if ($refunded->orderLineId === (int) $line->id) {
                return $refunded;
            }
        }

        return null;
    }

    /** "Basmati rice × 2, Dal × 1" */
    public function products(): string
    {
        return implode(', ', array_map(fn (RefundedLine $l): string => "{$l->name} × {$l->qty}", $this->lines));
    }

    /** @param  list<RefundedLine>  $lines */
    private static function rest(Order $order, array $lines, ?self $before): self
    {
        $none = Money::zero();

        return new self(
            $lines,
            true,
            $order->grandTotal()->subtract($before->amount ?? $none),
            $order->commissionTotal()->subtract($before->commission ?? $none),
            $order->sellerPayout()->subtract($before->storeShare ?? $none),
            $order->deliveryFee(),
        );
    }

    /** @param  list<RefundedLine>  $lines */
    private static function part(array $lines): self
    {
        $amount = array_sum(array_map(fn (RefundedLine $l): int => $l->amountPaise, $lines));
        $commission = array_sum(array_map(fn (RefundedLine $l): int => $l->commissionPaise, $lines));

        return new self(
            $lines,
            false,
            Money::fromPaise($amount),
            Money::fromPaise($commission),
            Money::fromPaise($amount - $commission),
            Money::zero(),
        );
    }
}
