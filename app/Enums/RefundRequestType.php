<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** What the customer wants done about the items on a refund / return request. */
enum RefundRequestType: string
{
    use HasOptions;

    case ReturnRefund = 'return_refund';

    case RefundOnly = 'refund_only';

    case Replacement = 'replacement';

    case MissingItem = 'missing_item';

    public function label(): string
    {
        return match ($this) {
            self::ReturnRefund => 'Return & refund',
            self::RefundOnly => 'Refund only',
            self::Replacement => 'Replacement',
            self::MissingItem => 'Report missing item',
        };
    }

    /** Types an admin may settle with no money moving (goods resent instead). */
    public function resolvableWithoutRefund(): bool
    {
        return $this === self::Replacement || $this === self::MissingItem;
    }
}
