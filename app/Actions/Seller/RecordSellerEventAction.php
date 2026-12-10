<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Enums\UserRole;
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
    public function handle(
        int $sellerId,
        SellerEvent $event,
        ?User $by,
        ?string $reason = null,
        array $meta = [],
    ): SellerAccountEvent {
        $reason = $reason === null ? null : trim($reason);

        return SellerAccountEvent::query()->create([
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
