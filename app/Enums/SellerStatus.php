<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a seller sits in the approval workflow. Only Approved may trade.
 */
enum SellerStatus: string
{
    use HasOptions;

    case Pending = 'pending';

    case Approved = 'approved';

    case Rejected = 'rejected';

    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Suspended => 'Suspended',
        };
    }

    /** Cuba badge class, so status colour is defined once. */
    public function colour(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Suspended => 'secondary',
        };
    }

    public function canTrade(): bool
    {
        return $this === self::Approved;
    }

    /** @return list<self> Statuses an admin may move this seller to. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Rejected],
            self::Approved => [self::Suspended],
            self::Rejected => [self::Pending],
            self::Suspended => [self::Approved],
        };
    }
}
