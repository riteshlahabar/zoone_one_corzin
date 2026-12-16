<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Point 79: where the commission on an order or a booking stands.
 *
 * OrderStatus and BookingStatus each say which stage a status is in, and
 * nothing else decides it: the dashboard, every report and the seller's
 * earnings read "earned" from here.
 */
enum CommissionStage: string
{
    /** Delivered, or the service completed. */
    case Earned = 'earned';

    /** Placed, not finished yet. */
    case Estimated = 'estimated';

    /** Cancelled, declined, rejected or refunded: no commission, and nothing owed to the store. */
    case NotEarned = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Earned => 'Earned',
            self::Estimated => 'Estimated',
            self::NotEarned => 'Not earned',
        };
    }

    /** Cuba badge class. */
    public function colour(): string
    {
        return match ($this) {
            self::Earned => 'success',
            self::Estimated => 'warning',
            self::NotEarned => 'secondary',
        };
    }
}
