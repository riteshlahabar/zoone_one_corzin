<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Where a customer's refund / return request sits. Decided once, by an admin. */
enum RefundRequestStatus: string
{
    use HasOptions;

    case Pending = 'pending';

    case Approved = 'approved';

    case Rejected = 'rejected';

    /** Settled with no money moving: a replacement or missing item resent. */
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting decision',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Resolved => 'Resolved without refund',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Resolved => 'info',
        };
    }
}
