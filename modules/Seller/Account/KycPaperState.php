<?php

declare(strict_types=1);

namespace Modules\Seller\Account;

/**
 * Where one required KYC paper stands, in the seller's terms. Derived from
 * App\Support\KycRequirement, never stored: the rule lives there, this only
 * names its three answers for the seller's screens.
 */
enum KycPaperState: string
{
    case Missing = 'missing';

    case Awaiting = 'awaiting';

    case Rejected = 'rejected';

    case Verified = 'verified';

    public function label(): string
    {
        return match ($this) {
            self::Missing => 'Not uploaded',
            self::Awaiting => 'Uploaded — awaiting verification',
            self::Rejected => 'Rejected — upload again',
            self::Verified => 'Verified',
        };
    }

    /** Cuba badge colour. */
    public function colour(): string
    {
        return match ($this) {
            self::Missing => 'danger',
            self::Awaiting => 'warning',
            self::Rejected => 'danger',
            self::Verified => 'success',
        };
    }
}
