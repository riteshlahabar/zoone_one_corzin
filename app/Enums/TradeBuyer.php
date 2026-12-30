<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Who a trader supplies. */
enum TradeBuyer: string
{
    use HasOptions;

    case Retailers = 'retailers';
    case Hotels = 'hotels';
    case Resellers = 'resellers';
    case Bulk = 'bulk';

    public function label(): string
    {
        return match ($this) {
            self::Retailers => 'Retailers',
            self::Hotels => 'Hotels & restaurants',
            self::Resellers => 'Resellers',
            self::Bulk => 'Bulk buyers',
        };
    }
}
