<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\UserRole;
use App\Enums\WithdrawalStatus;
use App\Exceptions\WalletException;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/** An admin turning a withdrawal down. Writes no money; needs a reason. */
final class RejectWithdrawalAction
{
    /** @throws WalletException */
    public function handle(WithdrawalRequest $request, User $by, string $reason): WithdrawalRequest
    {
        if ($by->role !== UserRole::Admin) {
            throw WalletException::notAnAdministrator();
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw WalletException::reasonRequired();
        }

        return DB::transaction(function () use ($request, $by, $reason): WithdrawalRequest {
            $locked = WithdrawalRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isPending()) {
                throw WalletException::alreadyDecided();
            }

            $locked->forceFill([
                'status' => WithdrawalStatus::Rejected->value,
                'rejection_reason' => $reason,
                'decided_at' => IstDate::now(),
                'decided_by' => $by->id,
            ])->save();

            app(RecordSellerEventAction::class)->handle((int) $locked->seller_id, SellerEvent::WithdrawalRejected, $by, $reason, [
                'amount' => Money::fromPaise((int) $locked->amount_paise)->format(),
            ]);

            return $locked->refresh();
        });
    }
}
