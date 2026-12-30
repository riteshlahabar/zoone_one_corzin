<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Which sellers are offered a selling unit. Only stores with orders have any. */
enum SellingUnitUse: string
{
    use HasOptions;

    case Product = 'product';
    case Food = 'food';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Products',
            self::Food => 'Food',
            self::Both => 'Both',
        };
    }

    /** @return list<string> the values that cover one business type */
    public static function valuesFor(BusinessType $type): array
    {
        return match ($type) {
            BusinessType::Product => [self::Product->value, self::Both->value],
            BusinessType::Food => [self::Food->value, self::Both->value],
            BusinessType::Service, BusinessType::Lodging, BusinessType::PetrolPump, BusinessType::MarketYard => [],
        };
    }

    /** A value or label as typed in an import file, or null. */
    public static function fromInput(string $input): ?self
    {
        return match (strtolower(trim($input))) {
            'product', 'products' => self::Product,
            'food' => self::Food,
            'both' => self::Both,
            default => null,
        };
    }
}
