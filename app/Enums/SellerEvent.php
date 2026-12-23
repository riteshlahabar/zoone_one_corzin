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
    case KycDocumentUploaded = 'kyc_document_uploaded';
    case KycDocumentReplaced = 'kyc_document_replaced';
    case KycDocumentDeleted = 'kyc_document_deleted';
    case KycDocumentVerified = 'kyc_document_verified';
    case KycDocumentUnverified = 'kyc_document_unverified';
    case KycDocumentRejected = 'kyc_document_rejected';
    case ZoneUpdated = 'zone_updated';
    case CommissionSet = 'commission_set';
    case SubscriptionActivated = 'subscription_activated';
    case SubscriptionRejected = 'subscription_rejected';
    case SubscriptionAssigned = 'subscription_assigned';
    case SubscriptionExtended = 'subscription_extended';
    case SubscriptionCancelled = 'subscription_cancelled';
    case SubscriptionRenewed = 'subscription_renewed';
    case AutoRenewChanged = 'auto_renew_changed';
    case RevenueModelChanged = 'revenue_model_changed';
    case StoreCategoriesChanged = 'store_categories_changed';
    case FssaiVerified = 'fssai_verified';
    case FssaiRejected = 'fssai_rejected';
    case BankVerified = 'bank_verified';
    case WalletAdjusted = 'wallet_adjusted';
    case WithdrawalApproved = 'withdrawal_approved';
    case WithdrawalRejected = 'withdrawal_rejected';
    case CouponDeactivated = 'coupon_deactivated';
    case CouponReactivated = 'coupon_reactivated';
    case MarketplaceCategoriesChanged = 'marketplace_categories_changed';
    case StoreCreated = 'store_created';
    case StorePublished = 'store_published';
    case StoreUnpublished = 'store_unpublished';
    case StorePublishRequested = 'store_publish_requested';
    case StorePublishApproved = 'store_publish_approved';
    case StorePublishRejected = 'store_publish_rejected';
    case ListingWithdrawn = 'listing_withdrawn';
    case ListingReinstated = 'listing_reinstated';
    case ProductApproved = 'product_approved';
    case ProductRejected = 'product_rejected';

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
            self::KycDocumentUploaded => 'KYC document added',
            self::KycDocumentReplaced => 'KYC document edited',
            self::KycDocumentDeleted => 'KYC document deleted',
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
            self::CouponReactivated => 'Coupon reactivated by ZooneOne',
            self::MarketplaceCategoriesChanged => 'Marketplace category changed',
            self::StoreCreated => 'Store created',
            self::StorePublished => 'Store published',
            self::StoreUnpublished => 'Store unpublished',
            self::StorePublishRequested => 'Asked to publish the store',
            self::StorePublishApproved => 'Store publishing approved by ZooneOne',
            self::StorePublishRejected => 'Store publishing rejected by ZooneOne',
            self::ListingWithdrawn => 'Listing deactivated by ZooneOne',
            self::ListingReinstated => 'Listing reactivated by ZooneOne',
            self::ProductApproved => 'Product approved by ZooneOne',
            self::ProductRejected => 'Product rejected by ZooneOne',
            self::SubscriptionAssigned => 'Subscription assigned by ZooneOne',
            self::SubscriptionExtended => 'Subscription extended',
            self::SubscriptionCancelled => 'Subscription cancelled',
            self::SubscriptionRenewed => 'Subscription renewed automatically',
            self::AutoRenewChanged => 'Automatic renewal changed',
            self::RevenueModelChanged => 'Revenue model changed',
            self::StoreCategoriesChanged => 'Store categories changed',
            self::FssaiVerified => 'FSSAI document verified',
            self::FssaiRejected => 'FSSAI document rejected',
        };
    }

    /** Cuba badge class. */
    public function colour(): string
    {
        return match ($this) {
            self::Approved, self::Reinstated, self::Reactivated, self::KycDocumentVerified,
            self::SubscriptionActivated, self::BankVerified, self::WithdrawalApproved,
            self::StorePublished, self::StorePublishApproved, self::ListingReinstated, self::ProductApproved, self::SubscriptionAssigned, self::SubscriptionExtended,
            self::SubscriptionRenewed, self::FssaiVerified, self::CouponReactivated => 'success',
            self::Rejected, self::KycDocumentRejected, self::SubscriptionRejected, self::WithdrawalRejected,
            self::SubscriptionCancelled, self::FssaiRejected, self::ProductRejected, self::StorePublishRejected => 'danger',
            self::Suspended, self::DeactivatedInactive, self::CouponDeactivated,
            self::KycDocumentUnverified, self::KycDocumentReplaced, self::KycDocumentDeleted,
            self::StoreUnpublished, self::ListingWithdrawn => 'warning',
            default => 'primary',
        };
    }
}
