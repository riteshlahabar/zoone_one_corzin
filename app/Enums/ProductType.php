<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Simple: price, stock and SKU on the product. Variable: on each variation
 * only, the product row carries none a seller enters (points 17, 19).
 */
enum ProductType: string
{
    case Simple = 'simple';
    case Variable = 'variable';

    public function label(): string
    {
        return match ($this) {
            self::Simple => 'Simple product',
            self::Variable => 'Variable product',
        };
    }
}
