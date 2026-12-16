<?php

declare(strict_types=1);

namespace Modules\Seller\Account;

use App\Enums\SellerStatus;
use App\Models\SellerAccount;
use App\Support\SellerPanelAccess;

/**
 * Where the seller account's common KYC stands, and the message for it
 * (requirement 3): not completed, under review, needs attention (rejected),
 * approved, or suspended by ZooneOne. Stores can be created only when
 * approved; every screen that offers Add Store asks this one class.
 */
final class AccountKycStatus
{
    public const NOT_COMPLETED = 'not_completed';

    public const UNDER_REVIEW = 'under_review';

    public const REJECTED = 'rejected';

    public const APPROVED = 'approved';

    public const SUSPENDED = 'suspended';

    /** Approved, and a verified paper was changed: the stores are hidden, open work goes on. */
    public const RECHECK = 'recheck';

    public function __construct(
        private readonly KycChecklist $checklist,
        private readonly SellerPanelAccess $access,
    ) {}

    public function of(SellerAccount $account): string
    {
        if ($account->status === SellerStatus::Suspended || $account->status === SellerStatus::Inactive) {
            return self::SUSPENDED;
        }

        $states = array_column($this->checklist->requiredStates($account), 'state');
        $allVerified = ! array_filter($states, fn (KycPaperState $s): bool => $s !== KycPaperState::Verified);

        // Approved stays approved only while every required paper is still verified.
        if ($account->status === SellerStatus::Approved && $allVerified) {
            return self::APPROVED;
        }

        return match (true) {
            $this->access->isRechecking($account) => self::RECHECK,
            $account->status === SellerStatus::Rejected, in_array(KycPaperState::Rejected, $states, true) => self::REJECTED,
            in_array(KycPaperState::Missing, $states, true) => self::NOT_COMPLETED,
            default => self::UNDER_REVIEW,
        };
    }

    public function message(string $status): string
    {
        return match ($status) {
            self::NOT_COMPLETED => 'Complete your KYC verification to create your first store and start selling on our marketplace.',
            self::UNDER_REVIEW => 'Your KYC documents are under review. You can create your store once your verification is approved.',
            self::REJECTED => 'Your KYC verification requires attention. Please review the rejection reason and resubmit the required documents.',
            self::RECHECK => SellerPanelAccess::RECHECK_NOTICE,
            self::SUSPENDED => 'Your seller account is suspended by ZooneOne. Your stores cannot sell until it is reactivated.',
            default => 'Your KYC is approved. You can create and manage your stores.',
        };
    }

    /** The button the message offers: [label, route] or null. */
    public function action(string $status): ?array
    {
        return match ($status) {
            self::NOT_COMPLETED => ['Complete KYC', 'seller.kyc'],
            self::REJECTED => ['Update KYC', 'seller.kyc'],
            self::RECHECK => ['View KYC documents', 'seller.kyc'],
            self::APPROVED => ['Add Store', 'seller.stores.create'],
            default => null,
        };
    }

    public function mayCreateStores(SellerAccount $account): bool
    {
        return $this->of($account) === self::APPROVED;
    }
}
