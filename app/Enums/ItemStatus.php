<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a catalog item sits in moderation. Only a Published item may be sold,
 * and being published is not the same as being in stock — stock is two separate
 * flags on the item, one the seller's and one the admin's.
 */
enum ItemStatus: string
{
    use HasOptions;

    /** Seller is still writing it. Never visible to a customer. */
    case Draft = 'draft';

    /** Submitted by the seller, waiting on an admin decision. */
    case PendingReview = 'pending_review';

    case Published = 'published';

    /** Refused by admin, with a reason the seller is shown. */
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingReview => 'Pending review',
            self::Published => 'Published',
            self::Rejected => 'Rejected',
        };
    }

    /** Cuba badge class, so status colour is defined once. */
    public function colour(): string
    {
        return match ($this) {
            self::Draft => 'light',
            self::PendingReview => 'warning',
            self::Published => 'success',
            self::Rejected => 'danger',
        };
    }

    public function canSell(): bool
    {
        return $this === self::Published;
    }

    /**
     * @return list<self> Statuses this item may be moved to.
     *
     * Admin may publish from any unpublished state, because an admin entering a
     * catalog row is also the one approving it. A seller's own route is
     * Draft to PendingReview and back from Rejected.
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::PendingReview, self::Published],
            self::PendingReview => [self::Published, self::Rejected],
            self::Published => [self::Rejected],
            self::Rejected => [self::PendingReview, self::Published],
        };
    }
}
