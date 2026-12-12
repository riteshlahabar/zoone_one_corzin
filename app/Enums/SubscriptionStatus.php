<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * What an admin has decided about a store's subscription request. Whether an
 * active row is running, scheduled or over is a matter of dates, read through
 * SubscriptionState — never stored, so no sweep is needed to expire a plan.
 */
enum SubscriptionStatus: string
{
    use HasOptions;

    /** Requested, waiting for an admin to confirm the payment. */
    case Pending = 'pending';

    case Active = 'active';

    /** Refused by an admin, with a note the seller is shown. */
    case Rejected = 'rejected';

    /** Requirement 6.7: cancelled by admin; the store stops being covered at once. */
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting payment check',
            self::Active => 'Active',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Active => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'secondary',
        };
    }
}
