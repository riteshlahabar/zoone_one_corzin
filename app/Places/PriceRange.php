<?php

declare(strict_types=1);

namespace App\Places;

/** How expensive a place is, in the design's words. */
enum PriceRange: string
{
    case Budget = 'budget';
    case Moderate = 'moderate';
    case Premium = 'premium';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function symbol(): string
    {
        return match ($this) {
            self::Budget => '₹',
            self::Moderate => '₹₹',
            self::Premium => '₹₹₹',
        };
    }

    /** @return array<string, string> value => label, for a select */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $r): string => $r->label(), self::cases()));
    }
}
