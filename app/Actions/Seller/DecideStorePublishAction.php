<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Concerns\PutsStoreLive;
use App\Enums\SellerEvent;
use App\Exceptions\StorePublishBlockedException;
use App\Models\Seller;
use App\Models\User;
use App\Repositories\Contracts\StorePublishRepositoryContract;
use App\Support\StorePublishConditions;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * ZooneOne's decision on a store's publish request: approve, and the store is
 * live at once, or reject with a reason its seller reads. Only an admin
 * decides, on a request that still waits, and only on the one they were shown
 * ($request: the moment it was sent, as a Unix time).
 */
final class DecideStorePublishAction
{
    use PutsStoreLive;

    public const REASON_MIN = 5;

    public const REASON_MAX = 500;

    public function __construct(
        private readonly StorePublishConditions $conditions,
        private readonly StorePublishRepositoryContract $stores,
        private readonly RecordSellerEventAction $history,
    ) {}

    /** @throws StorePublishBlockedException */
    public function approve(int $storeId, ?int $request, User $by): Seller
    {
        $this->assertAdmin($by);

        return DB::transaction(function () use ($storeId, $request, $by): Seller {
            $store = $this->waitingStore($storeId, $request);

            // The subscription may have ended, or a listing been withdrawn, since the seller asked.
            $unmet = $this->conditions->unmet($store);

            if ($unmet !== null) {
                throw StorePublishBlockedException::conditionLost($this->conditions->adminMessage($unmet, $store));
            }

            $this->history->handle((int) $store->id, SellerEvent::StorePublishApproved, $by);

            return $this->putLive($store, $by);
        });
    }

    /** @throws StorePublishBlockedException */
    public function reject(int $storeId, ?int $request, string $reason, User $by): Seller
    {
        $this->assertAdmin($by);
        $reason = trim($reason);

        if (mb_strlen($reason) < self::REASON_MIN || mb_strlen($reason) > self::REASON_MAX) {
            throw new InvalidArgumentException('Give a reason of '.self::REASON_MIN.' to '.self::REASON_MAX.' characters; the seller reads it.');
        }

        return DB::transaction(function () use ($storeId, $request, $reason, $by): Seller {
            $store = $this->waitingStore($storeId, $request);
            $store->forceFill(['publish_requested_at' => null, 'publish_reject_reason' => $reason])->save();
            $this->history->handle((int) $store->id, SellerEvent::StorePublishRejected, $by, $reason);

            return $store->refresh();
        });
    }

    private function assertAdmin(User $by): void
    {
        if (! $by->isAdmin()) {
            throw StorePublishBlockedException::notAdmin();
        }
    }

    /** Locks the row first, so of two admins the second finds it decided. */
    private function waitingStore(int $storeId, ?int $request): Seller
    {
        $store = $this->stores->lock($storeId);

        if ($store === null || ! $store->awaitsPublishApproval()) {
            throw StorePublishBlockedException::alreadyDecided();
        }

        if ($store->publish_requested_at->getTimestamp() !== $request) {
            throw StorePublishBlockedException::changed();
        }

        return $store;
    }
}
