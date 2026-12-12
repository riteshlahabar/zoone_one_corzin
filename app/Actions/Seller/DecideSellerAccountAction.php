<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Exceptions\KycIncompleteException;
use App\Exceptions\StatusTransitionDeniedException;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\User;
use App\Support\IstDate;
use App\Support\KycRequirement;
use Illuminate\Support\Facades\DB;

/**
 * Admin's decision on a seller account (points 61, 63; multiple stores): the
 * account's KYC approval, rejection, suspension or reactivation.
 *
 * Approving needs every required KYC document verified, and lets the seller
 * add stores without sending documents again. Suspending an account stops
 * every one of its stores from trading (point 65) without touching each
 * store's own status, so reactivating brings back exactly what was there.
 * Reject, suspend and reactivate need a reason, which the seller sees.
 */
final class DecideSellerAccountAction
{
    public function __construct(
        private readonly KycRequirement $kyc,
        private readonly RecordSellerEventAction $history,
    ) {}

    /** @throws KycIncompleteException|StatusTransitionDeniedException */
    public function approve(SellerAccount $account, User $by): SellerAccount
    {
        $unmet = $this->kyc->unmet($account);

        if ($unmet !== []) {
            throw KycIncompleteException::for($unmet);
        }

        $event = $account->status === SellerStatus::Pending ? SellerEvent::Approved : SellerEvent::Reinstated;

        $approved = $this->move($account, SellerStatus::Approved, $event, $by, null, [
            'approved_at' => $account->approved_at ?? IstDate::now(),
        ]);

        // Requirement 14: a legacy store still pending is approved with its
        // account. KYC is its own status and is never approved by this.
        $approved->stores()->where('status', SellerStatus::Pending->value)->get()
            ->each(fn (Seller $store) => app(ApproveSellerAction::class)->handle($store, $by));

        return $approved->refresh();
    }

    public function reject(SellerAccount $account, string $reason, User $by): SellerAccount
    {
        return $this->move($account, SellerStatus::Rejected, SellerEvent::Rejected, $by, $reason);
    }

    public function suspend(SellerAccount $account, string $reason, User $by): SellerAccount
    {
        return $this->move($account, SellerStatus::Suspended, SellerEvent::Suspended, $by, $reason);
    }

    /** Suspended → approved again, or rejected → back to pending for a fresh review. */
    public function reactivate(SellerAccount $account, string $reason, User $by): SellerAccount
    {
        $target = $account->status === SellerStatus::Rejected ? SellerStatus::Pending : SellerStatus::Approved;

        return $this->move($account, $target, SellerEvent::Reactivated, $by, $reason);
    }

    /** @param  array<string, mixed>  $extra */
    private function move(SellerAccount $account, SellerStatus $target, SellerEvent $event, User $by, ?string $reason, array $extra = []): SellerAccount
    {
        $current = $account->status;
        $allowed = match ($current) {
            SellerStatus::Pending => [SellerStatus::Approved, SellerStatus::Rejected],
            SellerStatus::Approved => [SellerStatus::Suspended],
            SellerStatus::Rejected => [SellerStatus::Pending],
            SellerStatus::Suspended, SellerStatus::Inactive => [SellerStatus::Approved],
        };

        if (! in_array($target, $allowed, true)) {
            throw StatusTransitionDeniedException::from($current, $target);
        }

        if ($event !== SellerEvent::Approved && $event !== SellerEvent::Reinstated && trim((string) $reason) === '') {
            throw StatusTransitionDeniedException::reasonRequired($target);
        }

        return DB::transaction(function () use ($account, $current, $target, $event, $by, $reason, $extra): SellerAccount {
            $account->forceFill([
                'status' => $target->value,
                'status_reason' => $reason === null ? null : trim($reason),
                'status_changed_at' => IstDate::now(),
                'status_changed_by' => $by->id,
                ...$extra,
            ])->save();

            if ($target === SellerStatus::Approved) {
                $account->owner->update(['role' => UserRole::Seller]);
            }

            $this->history->forAccount((int) $account->id, $event, $by, $reason, [
                'account' => ['old' => $current->label(), 'new' => $target->label()],
            ]);

            return $account->refresh();
        });
    }
}
