<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Who asked for a transition. The seller queue, the customer cancel button and
 * the Razorpay webhook all reach the same state machine, so the table has to
 * know which of them is calling before it allows the move.
 */
enum OrderActor: string
{
    use HasOptions;

    case Customer = 'customer';

    case Seller = 'seller';

    /** Razorpay webhook — capture and refund callbacks. */
    case System = 'system';

    /** Marketplace operator, from the admin order screen (reinstated 10-12-2026). */
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Seller => 'Seller',
            self::System => 'System',
            self::Admin => 'Admin',
        };
    }
}
