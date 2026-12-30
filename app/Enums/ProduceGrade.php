<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** The grade of a trader's product. */
enum ProduceGrade: string
{
    use HasOptions;

    case Premium = 'premium';
    case Standard = 'standard';

    public function label(): string
    {
        return match ($this) {
            self::Premium => 'Premium',
            self::Standard => 'Standard',
        };
    }
}
