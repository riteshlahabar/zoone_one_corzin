<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\SellerEvent;
use App\Enums\UserRole;
use App\Enums\WithdrawalStatus;
use App\Exceptions\WalletException;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Repositories\Contracts\SellerBankAccountRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * An admin confirming a withdrawal was transferred. The approval and its
 * ledger debit are written in one transaction, against a locked row, so a
 * double click cannot debit twice.
 */
final class ApproveWithdrawalAction
{
    public function __construct(
        private readonly PostLedgerEntryAction $post,
        private readonly SellerBankAccountRepositoryContract $banks,
    ) {}

    /** @throws WalletException */
    public function handle(WithdrawalRequest $request, User $by, string $reference): WithdrawalRequest
    {
        if ($by->role !== UserRole::Admin) {
            throw WalletException::notAnAdministrator();
        }

        $reference = trim($reference);

        if ($reference === '') {
            throw WalletException::referenceRequired();
        }

        return DB::transaction(function () use ($request, $by, $reference): WithdrawalRequest {
            $locked = WithdrawalRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isPending()) {
                throw WalletException::alreadyDecided();
            }

            // Edited bank details lose their tick; never pay an unchecked account.
            if (! $this->banks->findForSeller((int) $locked->seller_id)?->isVerified()) {
                throw WalletException::bankNotVerifiedForPayment();
            }

            $locked->forceFill([
                'status' => WithdrawalStatus::Approved->value,
                'reference' => $reference,
                'decided_at' => IstDate::now(),
                'decided_by' => $by->id,
            ])->save();

            $this->post->handle(
                sellerId: (int) $locked->seller_id,
                type: LedgerEntryType::Withdrawal,
                direction: LedgerDirection::Debit,
                amountPaise: (int) $locked->amount_paise,
                withdrawalId: (int) $locked->id,
                note: 'Bank ref '.$reference,
                createdBy: (int) $by->id,
            );

            app(RecordSellerEventAction::class)->handle((int) $locked->seller_id, SellerEvent::WithdrawalApproved, $by, meta: [
                'amount' => Money::fromPaise((int) $locked->amount_paise)->format(),
                'reference' => $reference,
            ]);

            return $locked->refresh();
        });
    }
}
