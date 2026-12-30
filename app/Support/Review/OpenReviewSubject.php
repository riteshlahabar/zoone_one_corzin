<?php

declare(strict_types=1);

namespace App\Support\Review;

/**
 * What a review without an order or booking is about: a store, or a place the
 * admin added, of a type that takes enquiries only (BusinessType::enquiryOnly()).
 */
final readonly class OpenReviewSubject
{
    private function __construct(public ?int $sellerId, public ?int $placeId) {}

    public static function store(int $sellerId): self
    {
        return new self($sellerId, null);
    }

    public static function place(int $placeId): self
    {
        return new self(null, $placeId);
    }

    /** reviews.store_review_key, which is unique: one review per customer. */
    public function key(int $customerId): string
    {
        return ($this->placeId === null ? "seller-{$this->sellerId}" : "place-{$this->placeId}")."-by-{$customerId}";
    }
}
