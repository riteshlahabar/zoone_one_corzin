<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a seller sits in the approval workflow. Only Approved may trade.
 *
 * Inactive is the one status no human sets: the nightly sweep moves a store
 * there after a month without the owner touching the panel, and only an admin
 * who has verified the store can move it back.
 */
enum SellerStatus: string
{
    use HasOptions;

    case Pending = 'pending';

    case Approved = 'approved';

    case Rejected = 'rejected';

    case Suspended = 'suspended';

    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Suspended => 'Suspended',
            self::Inactive => 'Inactive',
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
            self::Inactive => 'dark',
        };
    }

    public function canTrade(): bool
    {
        return $this === self::Approved;
    }

    /**
     * What the seller is told on their own status screen. Here rather than in
     * the Blade because a status with no copy of its own used to fall through
     * to the suspension wording, which is the wrong thing to tell a store.
     */
    public function sellerNotice(): string
    {
        return match ($this) {
            self::Pending => 'Your store is waiting for review. KYC is compulsory: your store can be approved, and start selling, only once every required KYC paper is uploaded and verified by an administrator.',
            self::Approved => 'Your store is approved and can trade.',
            self::Rejected => 'Your application was not approved. Correct the points below and your store will be reviewed again.',
            self::Suspended => 'Your store is suspended and cannot trade. Contact support once the reason below is resolved.',
            self::Inactive => 'Your store was deactivated because the panel was not used for a month. Contact support — an administrator reactivates it once your store details are verified.',
        };
    }

    /** @return list<self> Every legal next status, whoever decides it. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Rejected],
            self::Approved => [self::Suspended, self::Inactive],
            self::Rejected => [self::Pending],
            self::Suspended => [self::Approved],
            self::Inactive => [self::Approved],
        };
    }

    /**
     * @return list<self> The subset an admin may choose on the review screen.
     *                    Inactive is the sweep's decision, never a button.
     */
    public function adminTransitions(): array
    {
        return array_values(array_filter(
            $this->allowedTransitions(),
            fn (self $target): bool => $target !== self::Inactive,
        ));
    }
}
