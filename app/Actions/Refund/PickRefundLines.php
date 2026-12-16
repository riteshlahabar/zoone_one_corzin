<?php

declare(strict_types=1);

namespace App\Actions\Refund;

use App\Exceptions\RefundBlockedException;
use App\Models\Order;
use App\Support\Refund\RefundableProducts;
use App\Support\Refund\RefundedLine;

/**
 * Turns the customer's item choice (order line id => quantity) into the rows
 * a refund request stores, pricing each from the order line's own snapshot —
 * never from anything the client sent.
 *
 * Every id must be a line of this order, named once, and every quantity
 * 1..what is still open (RefundableProducts). The price of each is
 * RefundedLine's rule: what was paid for it.
 */
final class PickRefundLines
{
    /**
     * @param  array<int|string, int|string>  $quantities  order line id => qty
     * @return list<array{order_line_id: int, qty: int, amount_paise: int}>
     *
     * @throws RefundBlockedException
     */
    public function handle(Order $order, array $quantities): array
    {
        if ($quantities === []) {
            throw RefundBlockedException::noItemsSelected();
        }

        $open = RefundableProducts::of($order);

        if ($open === []) {
            throw RefundableProducts::hasOpenRequest($order) ? RefundBlockedException::requestOpen() : RefundBlockedException::nothingLeft();
        }

        $lines = $order->lines->keyBy('id');
        $already = $order->refundedQuantities();
        $picked = [];

        foreach ($quantities as $lineId => $qty) {
            $line = $lines->get((int) $lineId);
            $qty = filter_var($qty, FILTER_VALIDATE_INT);

            if ($line === null || isset($picked[$line->id]) || $qty === false || $qty < 1 || $qty > ($open[$line->id] ?? 0)) {
                throw RefundBlockedException::invalidItem();
            }

            $picked[$line->id] = [
                'order_line_id' => (int) $line->id,
                'qty' => $qty,
                'amount_paise' => RefundedLine::of($line, $qty, $already[$line->id] ?? 0)->amountPaise,
            ];
        }

        return array_values($picked);
    }
}
