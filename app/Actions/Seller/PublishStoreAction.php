<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Models\Seller;
use App\Models\User;
use App\Support\KycRequirement;
use App\Support\StoreListingCount;
use App\Support\SubscriptionGate;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Publish Store / Unpublish Store (requirements 9, 11, 12).
 *
 * Publishing checks, in order, on the backend — a disabled button is never
 * the only guard: the store is the caller's own; the account's common KYC is
 * approved and the store may trade (admin restrictions: not suspended or
 * rejected); the minimum number of eligible listings is met; and, while
 * ZooneOne offers plans, the store has a running subscription (today's rule,
 * answer 5 — the revenue-model decisions are still open). Without one the
 * caller is told so, and the store stays unpublished.
 *
 * Unpublishing hides the store and its listings from customers and deletes
 * nothing: orders, bookings, payments and history stay as they are.
 */
final class PublishStoreAction
{
    public const NEEDS_PLAN = 1;

    public function __construct(
        private readonly KycRequirement $kyc,
        private readonly StoreListingCount $listings,
        private readonly SubscriptionGate $gate,
        private readonly RecordSellerEventAction $history,
    ) {}

    /** @throws InvalidArgumentException with code NEEDS_PLAN when only a subscription is missing */
    public function publish(Seller $store, User $by): Seller
    {
        $this->assertOwnedBy($store, $by);

        if (! ($store->account?->isApproved() ?? false) || ! $this->kyc->isMet($store)) {
            throw new InvalidArgumentException('Complete your KYC verification before publishing a store.');
        }

        if (! $this->kyc->allowsTrading($store)) {
            throw new InvalidArgumentException('This store is '.strtolower($store->status->label()).' by ZooneOne and cannot be published.');
        }

        $remaining = $this->listings->remaining($store);

        if ($remaining > 0) {
            throw new InvalidArgumentException(
                "Add {$remaining} more ".$this->listings->noun($store, $remaining).' to unlock publishing and make your store available to customers.'
                    .$this->listings->waitingNote($store)
            );
        }

        if (! $this->gate->allowsPublishing((int) $store->id)) {
            throw new InvalidArgumentException('Choose a subscription plan for this store to publish it.', self::NEEDS_PLAN);
        }

        return $this->set($store, true, $by);
    }

    public function unpublish(Seller $store, User $by): Seller
    {
        $this->assertOwnedBy($store, $by);

        return $this->set($store, false, $by);
    }

    private function assertOwnedBy(Seller $store, User $by): void
    {
        if ((int) $store->user_id !== (int) $by->id && ! $by->isAdmin()) {
            throw new InvalidArgumentException('That store is not yours.');
        }
    }

    private function set(Seller $store, bool $published, User $by): Seller
    {
        if ($store->is_published === $published) {
            return $store;
        }

        return DB::transaction(function () use ($store, $published, $by): Seller {
            $store->forceFill(['is_published' => $published])->save();
            $this->history->handle((int) $store->id, $published ? SellerEvent::StorePublished : SellerEvent::StoreUnpublished, $by);

            return $store->refresh();
        });
    }
}
