<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Where in the restaurant a table stands. */
enum DiningArea: string
{
    use HasOptions;

    case Indoor = 'indoor';
    case Outdoor = 'outdoor';
    case AirConditioned = 'ac';
    case Family = 'family';

    public function label(): string
    {
        return match ($this) {
            self::Indoor => 'Indoor',
            self::Outdoor => 'Outdoor',
            self::AirConditioned => 'AC',
            self::Family => 'Family',
        };
    }

    /** From an import file: the word a person reads, or the stored value. */
    public static function fromInput(string $value): ?self
    {
        return self::tryFrom(strtolower(trim($value)));
    }
}
