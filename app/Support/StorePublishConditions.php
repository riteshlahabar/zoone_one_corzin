<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\StorePublishCondition;
use App\Models\Seller;

/**
 * What a store needs before it may be published (requirements 9, 11, 12),
 * checked when the seller asks and again when ZooneOne approves, in this
 * order: the account's common KYC is approved; the store may trade (not
 * suspended or rejected); it has the minimum of eligible listings; and, while
 * ZooneOne offers plans, it has a running subscription.
 */
final class StorePublishConditions
{
    public function __construct(
        private readonly KycRequirement $kyc,
        private readonly StoreListingCount $listings,
        private readonly SubscriptionGate $gate,
    ) {}

    /** The first condition the store does not meet, or null when it may be published. */
    public function unmet(Seller $store): ?StorePublishCondition
    {
        return match (true) {
            ! ($store->account?->isApproved() ?? false) || ! $this->kyc->isMet($store) => StorePublishCondition::Kyc,
            ! $this->kyc->allowsTrading($store) => StorePublishCondition::Status,
            $this->listings->remaining($store) > 0 => StorePublishCondition::Listings,
            ! $this->gate->allowsPublishing((int) $store->id) => StorePublishCondition::Subscription,
            default => null,
        };
    }

    /** Told to the seller, with the next step. */
    public function sellerMessage(StorePublishCondition $unmet, Seller $store): string
    {
        $remaining = $this->listings->remaining($store);

        return match ($unmet) {
            StorePublishCondition::Kyc => 'Complete your KYC verification before publishing a store.',
            StorePublishCondition::Status => 'This store is '.strtolower($store->status->label()).' by ZooneOne and cannot be published.',
            StorePublishCondition::Listings => "Add {$remaining} more ".$this->listings->noun($store, $remaining)
                .' to unlock publishing and make your store available to customers.'.$this->listings->waitingNote($store),
            StorePublishCondition::Subscription => 'Choose a subscription plan for this store to publish it.',
        };
    }

    /** Told to the admin who tried to approve it. */
    public function adminMessage(StorePublishCondition $unmet, Seller $store): string
    {
        $remaining = $this->listings->remaining($store);

        return match ($unmet) {
            StorePublishCondition::Kyc => 'the seller\'s account or KYC is not approved.',
            StorePublishCondition::Status => 'the store is '.strtolower($store->status->label()).'.',
            StorePublishCondition::Listings => "it needs {$remaining} more ".$this->listings->noun($store, $remaining).'.',
            StorePublishCondition::Subscription => 'it has no running subscription.',
        };
    }
}
