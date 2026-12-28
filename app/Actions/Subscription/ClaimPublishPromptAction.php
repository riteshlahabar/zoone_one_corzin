<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\Seller;
use App\Models\SellerSubscription;

/**
 * Stamps the store's plan as its "Now publish your store" popup opens. False
 * when another tab or device showed it first: the where clause decides, not a
 * read before it. A period queued behind the running one is stamped with it.
 */
final class ClaimPublishPromptAction
{
    public function handle(Seller $store): bool
    {
        return SellerSubscription::query()
            ->where('seller_id', $store->id)
            ->where('status', SubscriptionStatus::Active->value)
            ->where('ends_at', '>', now())
            ->whereNull('publish_prompted_at')
            ->update(['publish_prompted_at' => now()]) > 0;
    }
}
