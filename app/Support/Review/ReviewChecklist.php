<?php

declare(strict_types=1);

namespace App\Support\Review;

use App\Enums\BookingStatus;
use App\Enums\OrderStatus;
use App\Enums\ReviewSource;
use App\Enums\TableBookingStatus;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Review;
use App\Models\TableBooking;

/**
 * What a customer may rate on one order or booking, and what is done already:
 * the shop first, then each product (or the booked service). A table booking
 * has the shop alone.
 *
 * Built from a record the caller loaded for its own customer. The lists load
 * `reviews`, `lines` and `seller` up front, so a page of rows stays flat.
 */
final class ReviewChecklist
{
    /** @param  list<ReviewPart>  $parts */
    private function __construct(
        public readonly ReviewSource $source,
        public readonly int $id,
        public readonly string $reference,
        public readonly int $sellerId,
        public readonly bool $finished,
        public readonly array $parts,
    ) {}

    public static function of(Order|Booking|TableBooking $record): self
    {
        $record->loadMissing($record instanceof Order ? ['reviews', 'lines', 'seller'] : ['reviews', 'seller']);

        // A shop review has no item, so it answers to the key ''.
        $given = $record->reviews->mapWithKeys(fn (Review $r): array => [(string) $r->item_id => (int) $r->rating]);
        $items = match (true) {
            $record instanceof Order => $record->lines->pluck('item_name', 'item_id')->all(),
            $record instanceof Booking => [(int) $record->service_item_id => $record->service_name],
            default => [], // a table booking rates the restaurant only
        };

        $parts = [new ReviewPart(ReviewPart::STORE, (string) $record->seller?->store_name, null, $given->get(''))];

        foreach ($items as $itemId => $name) {
            $parts[] = new ReviewPart('i'.$itemId, (string) $name, (int) $itemId, $given->get((string) $itemId));
        }

        return new self(
            source: match (true) {
                $record instanceof Order => ReviewSource::Order,
                $record instanceof Booking => ReviewSource::Booking,
                default => ReviewSource::TableBooking,
            },
            id: (int) $record->id,
            reference: (string) ($record instanceof Order ? $record->order_number : $record->reference),
            sellerId: (int) $record->seller_id,
            finished: in_array($record->status, [OrderStatus::Delivered, BookingStatus::Completed, TableBookingStatus::Completed], true),
            parts: $parts,
        );
    }

    /** @return array<string, ReviewPart> the parts still to rate, by key */
    public function remaining(): array
    {
        $open = [];

        foreach ($this->parts as $part) {
            if (! $part->isDone()) {
                $open[$part->key] = $part;
            }
        }

        return $open;
    }

    /** Received, with something left to rate: the "Rate & Review" button. */
    public function isOpen(): bool
    {
        return $this->finished && $this->remaining() !== [];
    }

    /** Received and everything rated: "Reviewed". */
    public function isComplete(): bool
    {
        return $this->finished && $this->remaining() === [];
    }
}
