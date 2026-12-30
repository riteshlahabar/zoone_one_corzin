<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PumpChargerType: string
{
    use HasOptions;

    case Ac = 'ac';
    case DcFast = 'dc_fast';

    public function label(): string
    {
        return match ($this) {
            self::Ac => 'AC',
            self::DcFast => 'DC fast',
        };
    }
}
