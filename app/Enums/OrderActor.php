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

    case Admin = 'admin';

    /** Razorpay webhook — capture and refund callbacks. */
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Seller => 'Seller',
            self::Admin => 'Admin',
            self::System => 'System',
        };
    }
}
