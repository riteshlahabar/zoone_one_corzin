<?php

declare(strict_types=1);

namespace App\Support\Review;

/** One thing to rate on a finished order or booking: the shop, a product or the service. */
final class ReviewPart
{
    public const STORE = 'store';

    /** @param  int|null  $rating  the stars already given, null while it waits */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly ?int $itemId,
        public readonly ?int $rating,
    ) {}

    public function isStore(): bool
    {
        return $this->itemId === null;
    }

    public function isDone(): bool
    {
        return $this->rating !== null;
    }
}
