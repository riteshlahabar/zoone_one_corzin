<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * A subscription as a person reads it: the stored status plus today's date.
 * Derived on the model, never written, so it can never go stale.
 */
enum SubscriptionState: string
{
    use HasOptions;

    case Pending = 'pending';

    /** Confirmed, and queued behind the store's current period. */
    case Scheduled = 'scheduled';

    case Running = 'running';

    case Expired = 'expired';

    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting payment check',
            self::Scheduled => 'Starts later',
            self::Running => 'Running',
            self::Expired => 'Expired',
            self::Rejected => 'Rejected',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Scheduled => 'info',
            self::Running => 'success',
            self::Expired => 'light',
            self::Rejected => 'danger',
        };
    }
}
