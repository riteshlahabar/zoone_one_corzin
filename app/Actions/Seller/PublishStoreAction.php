<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Concerns\PutsStoreLive;
use App\Actions\Subscription\ClaimPublishPromptAction;
use App\Enums\SellerEvent;
use App\Enums\StorePublishCondition;
use App\Models\Seller;
use App\Models\User;
use App\Repositories\Contracts\StorePublishRepositoryContract;
use App\Support\IstDate;
use App\Support\StorePublishConditions;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Publish Store / Unpublish Store (requirements 9, 11, 12).
 *
 * Publishing checks on the backend — a disabled button is never the only
 * guard: the store is the caller's own, and it meets StorePublishConditions.
 * Then a store ZooneOne has not approved yet does not go live: a publish
 * request is sent and waits for DecideStorePublishAction (owner, 23-12-2026).
 * Approval is given once, so a store that has it is published at once.
 *
 * Unpublishing hides the store and its listings from customers and deletes
 * nothing: orders, bookings, payments, history and the approval stay.
 */
final class PublishStoreAction
{
    use PutsStoreLive;

    public const NEEDS_PLAN = 1;

    public function __construct(
        private readonly StorePublishConditions $conditions,
        private readonly StorePublishRepositoryContract $stores,
        private readonly RecordSellerEventAction $history,
        private readonly ClaimPublishPromptAction $prompt,
    ) {}

    /**
     * The store comes back published, or waiting for ZooneOne's approval.
     *
     * @throws InvalidArgumentException with code NEEDS_PLAN when only a subscription is missing
     */
    public function publish(Seller $store, User $by): Seller
    {
        return DB::transaction(function () use ($store, $by): Seller {
            $store = $this->ownStore($store, $by);

            // One request at a time: pressing Publish again changes nothing.
            if ($store->awaitsPublishApproval() && ! $by->isAdmin()) {
                return $store;
            }

            $unmet = $this->conditions->unmet($store);

            if ($unmet !== null) {
                throw new InvalidArgumentException(
                    $this->conditions->sellerMessage($unmet, $store),
                    $unmet === StorePublishCondition::Subscription ? self::NEEDS_PLAN : 0,
                );
            }

            return match (true) {
                $store->is_published => $store,
                $store->isApprovedToPublish(), $by->isAdmin() => $this->putLive($store, $by),
                default => $this->request($store, $by),
            };
        });
    }

    public function unpublish(Seller $store, User $by): Seller
    {
        return DB::transaction(function () use ($store, $by): Seller {
            $store = $this->ownStore($store, $by);

            if (! $store->is_published) {
                return $store;
            }

            $store->forceFill(['is_published' => false])->save();
            $this->history->handle((int) $store->id, SellerEvent::StoreUnpublished, $by);
            // Hidden on purpose: a plan renewed while it was live does not ask to publish it.
            $this->prompt->handle($store);

            return $store->refresh();
        });
    }

    private function request(Seller $store, User $by): Seller
    {
        $store->forceFill(['publish_requested_at' => IstDate::now(), 'publish_reject_reason' => null])->save();
        $this->history->handle((int) $store->id, SellerEvent::StorePublishRequested, $by);

        return $store->refresh();
    }

    /** The store as it stands now, locked, and only for its owner or an admin. */
    private function ownStore(Seller $store, User $by): Seller
    {
        $locked = $this->stores->lock((int) $store->id);

        if ($locked === null || ((int) $locked->user_id !== (int) $by->id && ! $by->isAdmin())) {
            throw new InvalidArgumentException('That store is not yours.');
        }

        return $locked;
    }
}
