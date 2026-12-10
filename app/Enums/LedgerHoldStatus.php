<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a held ledger credit stands. Only an online order's earning is ever
 * held; every other row has no hold status (null).
 */
enum LedgerHoldStatus: string
{
    use HasOptions;

    /** Inside the return window, or a refund request is awaiting a decision. */
    case OnHold = 'on_hold';

    /** Window closed with no open request: counts towards Available. */
    case Released = 'released';

    /** Refunded while held: the refund debit cancels it, the store gets nothing. */
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::OnHold => 'On hold',
            self::Released => 'Released',
            self::Reversed => 'Reversed',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::OnHold => 'warning',
            self::Released => 'success',
            self::Reversed => 'danger',
        };
    }
}
