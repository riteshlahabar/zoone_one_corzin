<?php

declare(strict_types=1);

namespace App\Support\Wallet;

use App\Support\Money;

/**
 * One store's wallet at a glance.
 *
 *   balance    = ledger credits − debits (negative = dues to ZooneOne)
 *   available  = balance − pending withdrawals − pending settlements, never < 0
 */
final readonly class WalletSummary
{
    public function __construct(
        public Money $balance,
        public Money $pendingWithdrawals,
        public Money $pendingSettlements,
        public Money $minimumWithdrawal,
    ) {}

    public function available(): Money
    {
        $left = $this->balance->subtract($this->pendingWithdrawals)->subtract($this->pendingSettlements);

        return $left->isNegative() ? Money::zero() : $left;
    }

    /** The store owes ZooneOne: COD commission collected and not yet handed over. */
    public function hasDues(): bool
    {
        return $this->balance->isNegative();
    }

    public function dues(): Money
    {
        return $this->hasDues() ? Money::fromPaise(-$this->balance->toPaise()) : Money::zero();
    }

    public function canWithdraw(): bool
    {
        return ! $this->minimumWithdrawal->greaterThan($this->available());
    }
}
