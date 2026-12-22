<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Why a row is on a store's wallet ledger.
 *
 * Refund is written by RecordOrderRefundAction when a delivered order, or some
 * of its products, is refunded; an admin may also file an adjustment under it.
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
            // Orders and completed bookings both post it; the stored value stays order_earning.
            self::OrderEarning => 'Earning',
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
