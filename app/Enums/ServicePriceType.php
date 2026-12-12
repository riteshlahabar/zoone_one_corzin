<?php

declare(strict_types=1);

namespace App\Enums;

/** How a service is priced (point 40, decision #54). */
enum ServicePriceType: string
{
    case Fixed = 'fixed';
    case StartingFrom = 'starting_from';
    case Quotation = 'quotation';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Fixed price',
            self::StartingFrom => 'Starting from',
            self::Quotation => 'Request quotation',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(array_map(fn (self $c) => $c->value, self::cases()), array_map(fn (self $c) => $c->label(), self::cases()));
    }
}
