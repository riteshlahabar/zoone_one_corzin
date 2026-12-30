<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** The minimum order a buyer looks for on the traders list, in kilograms. */
enum TraderOrderBand: string
{
    use HasOptions;

    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';

    public function label(): string
    {
        return match ($this) {
            self::Small => 'Up to 100 kg',
            self::Medium => '100–500 kg',
            self::Large => '500 kg and above',
        };
    }

    /** @return array{0: int, 1: ?int} the smallest and the largest quantity, both included; null has no end */
    public function kilograms(): array
    {
        return match ($this) {
            self::Small => [0, 100],
            self::Medium => [100, 500],
            self::Large => [500, null],
        };
    }
}
