<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where one settlement to one store sits. Two cases, because there are two
 * things that happen to a settlement: it is built, then it is paid.
 *
 * No Failed case. A bounced bank transfer is real, but nothing writes it yet —
 * MarkPayoutPaidAction is the only writer there is — and a status no action
 * can set is a status a screen would offer and never reach. It belongs here
 * the day a MarkPayoutFailedAction does.
 */
enum PayoutStatus: string
{
    use HasOptions;

    case Pending = 'pending';

    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Paid => 'Paid',
        };
    }

    /** Cuba badge class, so status colour is defined once. */
    public function colour(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
        };
    }

    public function isPaid(): bool
    {
        return $this === self::Paid;
    }

    /** @return list<self> Statuses an admin may move this settlement to. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Paid],
            self::Paid => [],
        };
    }
}
