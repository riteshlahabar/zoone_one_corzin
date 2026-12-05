<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A store's rating as one value: the average and the number of reviews behind
 * it. The two always travel together, because an average without its count
 * cannot be displayed honestly — 5.0 from one review is not 5.0 from two
 * hundred, and a card that shows only the number implies the second.
 *
 * Computed live from the reviews table. Nothing is denormalised onto sellers,
 * so no screen can read a stale average and no lane has to write to a shared
 * table to keep one fresh.
 */
final class SellerRating
{
    private function __construct(
        public readonly float $average,
        public readonly int $count,
    ) {}

    public static function none(): self
    {
        return new self(0.0, 0);
    }

    /**
     * An aggregate row carrying reviews_count and reviews_average. Null — no
     * matching rows at all on some drivers — is the same thing as unrated.
     */
    public static function fromAggregate(?object $row): self
    {
        $count = (int) ($row->reviews_count ?? 0);

        if ($row === null || $count === 0) {
            return self::none();
        }

        return new self(
            average: round((float) $row->reviews_average, 1),
            count: $count,
        );
    }

    /** An unrated store shows "New", never "0.0". */
    public function isUnrated(): bool
    {
        return $this->count === 0;
    }

    /** "4.9" — one decimal, always, so a card's width never jumps. */
    public function stars(): string
    {
        return number_format($this->average, 1);
    }

    /** How many of the five stars to paint solid. */
    public function filledStars(): int
    {
        return (int) round($this->average);
    }

    /** "4.9 (128 reviews)" — the whole label, formatted once. */
    public function label(): string
    {
        if ($this->isUnrated()) {
            return 'New';
        }

        return $this->stars().' ('.$this->count.' '
            .($this->count === 1 ? 'review' : 'reviews').')';
    }
}
