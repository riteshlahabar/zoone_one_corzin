<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** The order of the traders list. */
enum TraderSort: string
{
    use HasOptions;

    /** Nearest first with a location, else by name, as Nearby Places does. */
    case Recommended = 'recommended';
    case Rating = 'rating';
    case Name = 'name';

    public function label(): string
    {
        return match ($this) {
            self::Recommended => 'Recommended',
            self::Rating => 'Top rated',
            self::Name => 'Name A–Z',
        };
    }
}
