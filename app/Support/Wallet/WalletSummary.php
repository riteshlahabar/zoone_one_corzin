<?php

declare(strict_types=1);

namespace App\Support\Wallet;

use App\Support\Money;

/**
 * One store's wallet at a glance.
 *
 *   balance    = ledger credits − debits, held earnings included
 *   onHold     = online earnings still inside their return window
 *   released   = balance − onHold (negative = dues to ZooneOne)
 *   available  = released − pending withdrawals − pending settlements, never < 0
 */
final readonly class WalletSummary
{
    public function __construct(
        public Money $balance,
        public Money $pendingWithdrawals,
        public Money $pendingSettlements,
        public Money $minimumWithdrawal,
        public Money $onHold,
    ) {}

    /** What the store has earned outright: everything but held earnings. */
    public function released(): Money
    {
        return $this->balance->subtract($this->onHold);
    }

    public function available(): Money
    {
        $left = $this->released()->subtract($this->pendingWithdrawals)->subtract($this->pendingSettlements);

        return $left->isNegative() ? Money::zero() : $left;
    }

    /**
     * The store owes ZooneOne: COD commission collected and not yet handed
     * over, beyond what its released earnings cover. Held money is not netted
     * against dues — it may still be refunded.
     */
    public function hasDues(): bool
    {
        return $this->released()->isNegative();
    }

    public function dues(): Money
    {
        return $this->hasDues() ? Money::fromPaise(-$this->released()->toPaise()) : Money::zero();
    }

    public function canWithdraw(): bool
    {
        return ! $this->minimumWithdrawal->greaterThan($this->available());
    }
}
