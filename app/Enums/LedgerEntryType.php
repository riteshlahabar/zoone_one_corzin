<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Why a row is on a store's wallet ledger.
 *
 * Refund has no automatic writer in v1: only a rejected or cancelled order can
 * be refunded, and those never reach the ledger (it posts on delivery). It is
 * kept because the ledger's type list is part of the requirement, and an
 * admin adjustment for a returned order is filed under it.
 */
enum LedgerEntryType: string
{
    use HasOptions;

    case OrderEarning = 'order_earning';

    case CommissionDue = 'commission_due';

    case Payout = 'payout';

    case Withdrawal = 'withdrawal';

    case Adjustment = 'adjustment';

    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::OrderEarning => 'Order earning',
            self::CommissionDue => 'Commission due (COD)',
            self::Payout => 'Settlement paid',
            self::Withdrawal => 'Withdrawal',
            self::Adjustment => 'Adjustment',
            self::Refund => 'Refund',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::OrderEarning => 'success',
            self::CommissionDue => 'danger',
            self::Payout, self::Withdrawal => 'primary',
            self::Adjustment => 'info',
            self::Refund => 'warning',
        };
    }

    /** @return array<string, string> The two an admin may post by hand. */
    public static function manualOptions(): array
    {
        return [
            self::Adjustment->value => self::Adjustment->label(),
            self::Refund->value => self::Refund->label(),
        ];
    }
}
