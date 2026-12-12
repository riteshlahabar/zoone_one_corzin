<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where one payment attempt sits. An order may hold several of these: a failed
 * attempt is kept and a retry is a new row, so Failed is terminal here.
 *
 * There is no Authorized case and no partial refund. v1 captures at the
 * gateway in one step, and a refund is owed only when the whole order dies —
 * so the refunded amount is always the payment's own amount.
 */
enum PaymentStatus: string
{
    use HasOptions;

    case Created = 'created';

    case Paid = 'paid';

    case Failed = 'failed';

    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Awaiting payment',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
        };
    }

    /** Cuba badge class, so status colour is defined once. */
    public function colour(): string
    {
        return match ($this) {
            self::Created => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
            self::Refunded => 'dark',
        };
    }

    /** Money actually reached the marketplace and has not gone back. */
    public function isPaid(): bool
    {
        return $this === self::Paid;
    }

    /** Only a captured payment can be sent back. */
    public function isRefundable(): bool
    {
        return $this === self::Paid;
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /**
     * @return list<self> Same contract as SellerStatus::allowedTransitions().
     *                    ChangesPaymentStatus is the only reader.
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Created => [self::Paid, self::Failed],
            self::Paid => [self::Refunded],
            // A capture that lands after the unpaid sweep is still recorded, then refunded.
            self::Failed => [self::Paid],
            self::Refunded => [],
        };
    }
}
