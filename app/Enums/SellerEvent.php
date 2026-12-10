<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Every recorded thing that happened to a seller's account. One case per
 * hooked Action, so the history names exactly which decision it was.
 */
enum SellerEvent: string
{
    use HasOptions;

    case Registered = 'registered';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
    case Reinstated = 'reinstated';
    case Reactivated = 'reactivated';
    case DeactivatedInactive = 'deactivated_inactive';
    case KycDocumentVerified = 'kyc_document_verified';
    case KycDocumentUnverified = 'kyc_document_unverified';
    case KycDocumentRejected = 'kyc_document_rejected';
    case ZoneUpdated = 'zone_updated';
    case CommissionSet = 'commission_set';
    case SubscriptionActivated = 'subscription_activated';
    case SubscriptionRejected = 'subscription_rejected';
    case BankVerified = 'bank_verified';
    case WalletAdjusted = 'wallet_adjusted';
    case WithdrawalApproved = 'withdrawal_approved';
    case WithdrawalRejected = 'withdrawal_rejected';
    case CouponDeactivated = 'coupon_deactivated';
    case MarketplaceCategoriesChanged = 'marketplace_categories_changed';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registered',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Suspended => 'Suspended',
            self::Reinstated => 'Reinstated',
            self::Reactivated => 'Reactivated',
            self::DeactivatedInactive => 'Deactivated (inactive)',
            self::KycDocumentVerified => 'KYC document verified',
            self::KycDocumentUnverified => 'KYC document unverified',
            self::KycDocumentRejected => 'KYC document rejected',
            self::ZoneUpdated => 'Zone / trading settings changed',
            self::CommissionSet => 'Commission override set',
            self::SubscriptionActivated => 'Subscription activated',
            self::SubscriptionRejected => 'Subscription rejected',
            self::BankVerified => 'Bank details verified',
            self::WalletAdjusted => 'Wallet adjusted',
            self::WithdrawalApproved => 'Withdrawal approved',
            self::WithdrawalRejected => 'Withdrawal rejected',
            self::CouponDeactivated => 'Coupon deactivated',
            self::MarketplaceCategoriesChanged => 'Marketplace categories changed',
        };
    }

    /** Cuba badge class. */
    public function colour(): string
    {
        return match ($this) {
            self::Approved, self::Reinstated, self::Reactivated, self::KycDocumentVerified,
            self::SubscriptionActivated, self::BankVerified, self::WithdrawalApproved => 'success',
            self::Rejected, self::KycDocumentRejected, self::SubscriptionRejected, self::WithdrawalRejected => 'danger',
            self::Suspended, self::DeactivatedInactive, self::CouponDeactivated,
            self::KycDocumentUnverified => 'warning',
            default => 'primary',
        };
    }
}
