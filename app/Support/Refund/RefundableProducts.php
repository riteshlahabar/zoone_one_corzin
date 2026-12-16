<?php

declare(strict_types=1);

namespace App\Support\Refund;

use App\Enums\RefundRequestStatus;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\RefundRequestLine;

/**
 * Which products of an order a customer may still ask about, and how many.
 * The one rule, read by the screens and by RequestRefundAction.
 *
 *  - While a request is open nothing more can be asked: one at a time.
 *  - A quantity already refunded, or settled by a replacement, is used up.
 *  - A product whose request was rejected stays closed, all of it.
 */
final class RefundableProducts
{
    /** @return array<int, int> order line id => quantity still open; a closed product is left out */
    public static function of(Order $order): array
    {
        if (self::hasOpenRequest($order)) {
            return [];
        }

        $left = $order->lines->mapWithKeys(fn ($line): array => [(int) $line->id => (int) $line->quantity])->all();

        foreach ($order->refundRequests as $request) {
            foreach (self::quantitiesIn($request, $order) as $lineId => $qty) {
                $left[$lineId] = $request->status === RefundRequestStatus::Rejected ? 0 : ($left[$lineId] ?? 0) - $qty;
            }
        }

        return array_filter($left, fn (int $qty): bool => $qty > 0);
    }

    public static function hasOpenRequest(Order $order): bool
    {
        return $order->refundRequests->contains(fn (RefundRequest $request): bool => $request->isPending());
    }

    /** @return array<int, int> order line id => quantity. Requests raised before 11-12-2026 name no products: they mean the order. */
    public static function quantitiesIn(RefundRequest $request, Order $order): array
    {
        return $request->lines->isEmpty()
            ? $order->lines->mapWithKeys(fn ($line): array => [(int) $line->id => (int) $line->quantity])->all()
            : $request->lines->mapWithKeys(fn (RefundRequestLine $line): array => [(int) $line->order_line_id => (int) $line->qty])->all();
    }
}
