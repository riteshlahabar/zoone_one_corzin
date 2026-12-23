<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Seller;
use App\Repositories\Contracts\SellerRepositoryContract;

/**
 * Whether customers can see a store, in one sentence with the seller's next
 * step. "Live" is the storefront's own rule, never a guess from a payment.
 */
final class StoreLaunchStatus
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly StoreListingCount $listings,
    ) {}

    public function message(Seller $store): string
    {
        if ($this->sellers->findPubliclyListed((int) $store->id) !== null) {
            return 'Your store is live.';
        }

        if ($store->is_published) {
            return 'Your store is not visible to customers yet. Check its status under Store Management → All Stores.';
        }

        if ($store->awaitsPublishApproval()) {
            return 'Your store is waiting for ZooneOne approval. Customers see it once it is approved.';
        }

        $remaining = $this->listings->remaining($store);
        $step = $remaining > 0
            ? "add {$remaining} more ".$this->listings->noun($store, $remaining).', then publish your store'
            : 'publish your store';

        return "Your store is not published yet, so customers cannot see it. Next step: {$step} under Store Management → All Stores."
            .($remaining > 0 ? $this->listings->waitingNote($store) : '')
            .($store->isApprovedToPublish() ? '' : ' ZooneOne approves it before customers see it.');
    }
}
