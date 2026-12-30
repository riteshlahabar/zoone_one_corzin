<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Whether a trader has the product now, or buyers have to ask. */
enum TradeStock: string
{
    use HasOptions;

    case Available = 'available';
    case Ask = 'ask';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Ask => 'Ask for stock',
        };
    }
}
