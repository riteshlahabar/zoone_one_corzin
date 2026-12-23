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
 *   settlement cover = released − pending withdrawals, never < 0
 *   available  = settlement cover − pending settlements, never < 0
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

    /**
     * The most a settlement already built may still be paid. Pending
     * settlements are not taken off: they are what this money is for.
     */
    public function settlementCover(): Money
    {
        return self::notBelowZero($this->released()->subtract($this->pendingWithdrawals));
    }

    public function available(): Money
    {
        return self::notBelowZero($this->settlementCover()->subtract($this->pendingSettlements));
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

    private static function notBelowZero(Money $money): Money
    {
        return $money->isNegative() ? Money::zero() : $money;
    }
}
