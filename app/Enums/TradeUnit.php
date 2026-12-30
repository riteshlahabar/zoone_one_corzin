<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** The weight a trader's price and minimum order are given in. */
enum TradeUnit: string
{
    use HasOptions;

    case Kg = 'kg';
    case Quintal = 'quintal';

    public function label(): string
    {
        return $this->value;
    }

    public function kilograms(): int
    {
        return match ($this) {
            self::Kg => 1,
            self::Quintal => 100,
        };
    }
}
