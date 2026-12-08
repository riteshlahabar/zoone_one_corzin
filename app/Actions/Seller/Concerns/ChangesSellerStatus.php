<?php

declare(strict_types=1);

namespace App\Actions\Seller\Concerns;

use App\Enums\SellerStatus;
use App\Exceptions\StatusTransitionDeniedException;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;

/**
 * The mechanics every status decision shares: legality check, audit stamp, save.
 * The decision itself stays in its own Action.
 */
trait ChangesSellerStatus
{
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
        ?User $by,
        ?string $reason = null,
        array $extra = [],
    ): Seller {
        $current = $seller->status;

        if (! in_array($target, $current->allowedTransitions(), true)) {
            throw StatusTransitionDeniedException::from($current, $target);
        }

        $seller->forceFill([
            'status' => $target->value,
            'status_reason' => $reason,
            'status_changed_at' => IstDate::now(),
            'status_changed_by' => $by?->id,
            ...$extra,
        ])->save();

        return $seller->refresh();
    }
}
