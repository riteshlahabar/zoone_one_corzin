<?php

declare(strict_types=1);

namespace App\Actions\Seller\Concerns;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Exceptions\StatusTransitionDeniedException;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * The mechanics every status decision shares: legality check, audit stamp,
 * save, and the history row — in one transaction. The decision itself stays
 * in its own Action.
 */
trait ChangesSellerStatus
{
    /** Decisions the seller is told about, so a blank reason is refused. */
    private const REASONED_EVENTS = [SellerEvent::Rejected, SellerEvent::Suspended, SellerEvent::Reactivated];

    /**
     * @param  User|null  $by  The admin who decided, or null when the scheduler
     *                         did — status_changed_by is nullable for exactly
     *                         that case and the screens read it as "System".
     * @param  array<string, mixed>  $extra  Additional columns this decision sets.
     *
     * @throws StatusTransitionDeniedException
     */
    private function applyStatus(
        Seller $seller,
        SellerStatus $target,
        SellerEvent $event,
        ?User $by,
        ?string $reason = null,
        array $extra = [],
    ): Seller {
        $current = $seller->status;

        if (! in_array($target, $current->allowedTransitions(), true)) {
            throw StatusTransitionDeniedException::from($current, $target);
        }

        if (in_array($event, self::REASONED_EVENTS, true) && trim((string) $reason) === '') {
            throw StatusTransitionDeniedException::reasonRequired($target);
        }

        return DB::transaction(function () use ($seller, $current, $target, $event, $by, $reason, $extra): Seller {
            $seller->forceFill([
                'status' => $target->value,
                'status_reason' => $reason,
                'status_changed_at' => IstDate::now(),
                'status_changed_by' => $by?->id,
                ...$extra,
            ])->save();

            app(RecordSellerEventAction::class)->handle(
                sellerId: (int) $seller->id,
                event: $event,
                by: $by,
                reason: $reason,
                meta: ['status' => ['old' => $current->label(), 'new' => $target->label()]],
            );

            return $seller->refresh();
        });
    }
}
