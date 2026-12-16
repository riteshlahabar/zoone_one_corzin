<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use App\Enums\BookingStatus;
use App\Enums\BusinessType;
use App\Enums\OrderStatus;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one definition of a reportable order, shared by every report.
 *
 * Delivered, and dated by `delivered_at` rather than `placed_at`: a report is
 * read as "what did we earn in this window", and an order placed on the last
 * of the month and delivered on the first belongs to the month the money was
 * earned in — the same day settlement would claim it.
 */
trait ScopesDeliveredWindow
{
    private function delivered(Builder $query, ?DateTimeInterface $from, ?DateTimeInterface $to): Builder
    {
        return $query
            ->where('status', OrderStatus::Delivered->value)
            ->when($from !== null, fn (Builder $q) => $q->where('delivered_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('delivered_at', '<=', $to));
    }

    /** The same rule for a service booking: completed, and dated by `completed_at`. */
    private function completed(Builder $query, ?DateTimeInterface $from, ?DateTimeInterface $to): Builder
    {
        return $query
            ->where('status', BookingStatus::Completed->value)
            ->when($from !== null, fn (Builder $q) => $q->where('completed_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('completed_at', '<=', $to));
    }

    /** Narrows a query on orders or bookings to stores of one business type (Product, Food, Service). */
    private function inVertical(Builder $query, ?string $businessType): Builder
    {
        $type = BusinessType::tryFrom((string) $businessType);

        return $query->when(
            $type !== null,
            fn (Builder $q) => $q->whereHas('seller', fn (Builder $s) => $s->ofBusinessType($type)),
        );
    }
}
