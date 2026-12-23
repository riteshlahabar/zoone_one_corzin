<?php

declare(strict_types=1);

namespace App\Enums;

/** Where a store stands on its way to customers, for the badges of both panels. Derived, never stored. */
enum StorePublishState: string
{
    case Published = 'published';

    /** The seller asked to publish it and ZooneOne has not decided yet. */
    case Waiting = 'waiting';

    /** ZooneOne refused the last request; the seller reads why and may ask again. */
    case Rejected = 'rejected';

    case Unpublished = 'unpublished';

    public function label(): string
    {
        return match ($this) {
            self::Published => 'Published',
            self::Waiting => 'Waiting to publish',
            self::Rejected => 'Publish rejected',
            self::Unpublished => 'Unpublished',
        };
    }

    /** Cuba badge class. */
    public function colour(): string
    {
        return match ($this) {
            self::Published => 'success',
            self::Waiting => 'warning',
            self::Rejected => 'danger',
            self::Unpublished => 'secondary',
        };
    }
}
