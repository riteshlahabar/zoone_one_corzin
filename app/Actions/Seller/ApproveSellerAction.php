<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Concerns\ChangesSellerStatus;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Exceptions\KycIncompleteException;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;
use App\Support\KycRequirement;
use Illuminate\Support\Facades\DB;

/**
 * Approval is what lets a store trade, and what promotes its owner to a seller
 * account so the /seller panel opens to them. Both happen or neither does.
 */
final class ApproveSellerAction
{
    use ChangesSellerStatus;

    public function __construct(private readonly KycRequirement $kyc) {}

    /** @throws KycIncompleteException */
    public function handle(Seller $seller, User $by): Seller
    {
        // KYC is compulsory: no verified PAN and Aadhaar (both sides) and bank proof, no trading.
        $unmet = $this->kyc->unmet($seller);

        if ($unmet !== []) {
            throw KycIncompleteException::for($unmet);
        }

        return DB::transaction(function () use ($seller, $by): Seller {
            $seller = $this->applyStatus(
                seller: $seller,
                target: SellerStatus::Approved,
                event: $seller->status === SellerStatus::Pending ? SellerEvent::Approved : SellerEvent::Reinstated,
                by: $by,
                reason: null,
                extra: [
                    'approved_at' => $seller->approved_at ?? IstDate::now(),
                    // The inactivity clock starts the moment a store may
                    // trade. Unconditional, so a store coming back from
                    // suspension is not swept away by its old stamp.
                    'last_active_at' => IstDate::now(),
                ],
            );

            $seller->owner->update(['role' => UserRole::Seller]);

            // Approving a store of an account still pending approves the account
            // too: its KYC was just checked above (stores of accounts approved
            // before multiple stores existed).
            // One decision, one history line: the store's Approved event covers both.
            $account = $seller->account;
            if ($account !== null && $account->status === SellerStatus::Pending) {
                $account->forceFill([
                    'status' => SellerStatus::Approved->value,
                    'approved_at' => IstDate::now(),
                    'status_changed_at' => IstDate::now(),
                    'status_changed_by' => $by->id,
                ])->save();
            }

            return $seller;
        });
    }
}
