<?php

declare(strict_types=1);

namespace App\Support\Refund;

use App\Exceptions\RefundBlockedException;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\RefundRequest;
use App\Models\RefundRequestLine;
use App\Support\Money;

/**
 * What approving a refund request gives back, worked out from the order and
 * never from anything typed: the customer's money, the commission and the
 * store's share of it.
 *
 * Only the requested products count. When they are the whole order, at full
 * quantity, the order's own totals are used, so the delivery fee goes back too.
 */
final readonly class RefundQuote
{
    /** @param  list<RefundedLine>  $lines */
    private function __construct(
        public array $lines,
        public bool $wholeOrder,
        public Money $amount,
        public Money $commission,
        public Money $storeShare,
        public Money $deliveryFee,
    ) {}

    /** @throws RefundBlockedException a stored line that is not on this order, or too many of it */
    public static function for(Order $order, RefundRequest $request): self
    {
        // Requests raised before 11-12-2026 name no products: they mean the order.
        return $request->lines->isEmpty()
            ? self::forQuantities($order, $order->lines->pluck('quantity', 'id')->all())
            : self::forQuantities($order, $request->lines
                ->mapWithKeys(fn (RefundRequestLine $line): array => [(int) $line->order_line_id => (int) $line->qty])->all());
    }

    /**
     * @param  array<int, int>  $quantities  order line id => quantity
     *
     * @throws RefundBlockedException
     */
    public static function forQuantities(Order $order, array $quantities): self
    {
        $ordered = $order->lines->keyBy('id');
        $lines = [];

        foreach ($quantities as $lineId => $qty) {
            /** @var OrderLine|null $line */
            $line = $ordered->get($lineId);

            if ($line === null || $qty < 1 || $qty > (int) $line->quantity) {
                throw RefundBlockedException::invalidItem();
            }

            $lines[] = RefundedLine::of($line, (int) $qty);
        }

        $whole = count($lines) === $ordered->count()
            && array_filter($lines, fn (RefundedLine $line): bool => ! $line->whole) === [];

        return $whole ? self::whole($order, $lines) : self::part($lines);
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
    private static function whole(Order $order, array $lines): self
    {
        return new self($lines, true, $order->grandTotal(), $order->commissionTotal(), $order->sellerPayout(), $order->deliveryFee());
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
