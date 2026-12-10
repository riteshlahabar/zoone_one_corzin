<?php

declare(strict_types=1);

namespace App\Support\Wallet;

use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\SellerLedgerRepositoryContract;
use App\Repositories\Contracts\WithdrawalRepositoryContract;
use App\Support\Money;

/**
 * Reads a store's wallet figures. Computes nothing the repositories do not
 * already sum; the store id always comes from the caller's own scope.
 */
final class SellerWallet
{
    public function __construct(
        private readonly SellerLedgerRepositoryContract $ledger,
        private readonly WithdrawalRepositoryContract $withdrawals,
        private readonly PayoutRepositoryContract $payouts,
    ) {}

    public function summary(int $sellerId): WalletSummary
    {
        return new WalletSummary(
            balance: $this->ledger->balance($sellerId),
            pendingWithdrawals: $this->withdrawals->pendingTotalForSeller($sellerId),
            pendingSettlements: $this->payouts->pendingTotalForSeller($sellerId),
            minimumWithdrawal: self::minimumWithdrawal(),
            onHold: $this->ledger->onHold($sellerId),
        );
    }

    public static function minimumWithdrawal(): Money
    {
        return Money::fromPaise((int) config('seller.wallet.withdrawal_min_paise', 50000));
    }
}
