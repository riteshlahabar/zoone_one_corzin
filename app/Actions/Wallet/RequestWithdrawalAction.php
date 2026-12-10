<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Exceptions\WalletException;
use App\Models\Seller;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Repositories\Contracts\SellerBankAccountRepositoryContract;
use App\Support\Money;
use App\Support\Wallet\SellerWallet;
use Illuminate\Support\Facades\DB;

/**
 * A store asking for money out of its wallet.
 *
 * Re-checked here, not only on the screen: verified bank details, at least
 * the minimum, at most what is available (balance less pending withdrawals
 * and pending settlements). The store row is locked so two quick requests
 * cannot both spend the same balance.
 */
final class RequestWithdrawalAction
{
    public function __construct(
        private readonly SellerWallet $wallet,
        private readonly SellerBankAccountRepositoryContract $banks,
    ) {}

    /** @throws WalletException */
    public function handle(Seller $seller, Money $amount, User $by): WithdrawalRequest
    {
        return DB::transaction(function () use ($seller, $amount, $by): WithdrawalRequest {
            Seller::query()->whereKey($seller->id)->lockForUpdate()->first();

            if (! $this->banks->findForSeller((int) $seller->id)?->isVerified()) {
                throw WalletException::bankNotVerified();
            }

            $summary = $this->wallet->summary((int) $seller->id);

            if ($summary->minimumWithdrawal->greaterThan($amount)) {
                throw WalletException::belowMinimum($summary->minimumWithdrawal);
            }

            if ($amount->greaterThan($summary->available())) {
                throw WalletException::aboveAvailable($summary->available());
            }

            return WithdrawalRequest::query()->create([
                'seller_id' => $seller->id,
                'amount_paise' => $amount->toPaise(),
                'requested_by' => $by->id,
            ]);
        });
    }
}
