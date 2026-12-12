<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\SellerAccountEvent;
use App\Models\User;
use App\Support\IstDate;

/**
 * The one writer of seller_account_events. Every hooked Action calls this
 * inside its own transaction, so the history row and the change it describes
 * commit or roll back together.
 *
 * The actor follows from $by: null is the scheduler or a verified gateway
 * callback (System), an admin user is Admin, anyone else is the Seller.
 */
final class RecordSellerEventAction
{
    /** @param  array<string, mixed>  $meta */
    /** An event about one store; it is filed under the store's account as well. */
    public function handle(
        int $sellerId,
        SellerEvent $event,
        ?User $by,
        ?string $reason = null,
        array $meta = [],
    ): SellerAccountEvent {
        $accountId = (int) Seller::query()->whereKey($sellerId)->value('seller_account_id');

        return $this->record($accountId, $sellerId, $event, $by, $reason, $meta);
    }

    /** An event about the seller account itself — KYC, approval — which may have no store yet. */
    public function forAccount(
        int $accountId,
        SellerEvent $event,
        ?User $by,
        ?string $reason = null,
        array $meta = [],
    ): SellerAccountEvent {
        return $this->record($accountId, null, $event, $by, $reason, $meta);
    }

    /** @param  array<string, mixed>  $meta */
    private function record(int $accountId, ?int $sellerId, SellerEvent $event, ?User $by, ?string $reason, array $meta): SellerAccountEvent
    {
        $reason = $reason === null ? null : trim($reason);

        return SellerAccountEvent::query()->create([
            'seller_account_id' => $accountId === 0 ? null : $accountId,
            'seller_id' => $sellerId,
            'event' => $event->value,
            'actor_type' => $this->actorFor($by)->value,
            'actor_user_id' => $by?->id,
            'reason' => $reason === '' ? null : $reason,
            'meta' => $meta === [] ? null : $meta,
            'created_at' => IstDate::now(),
        ]);
    }

    private function actorFor(?User $by): SellerEventActor
    {
        return match (true) {
            $by === null => SellerEventActor::System,
            $by->role === UserRole::Admin => SellerEventActor::Admin,
            default => SellerEventActor::Seller,
        };
    }
}
