<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * The three fixed super-categories. Every category admin creates hangs off
 * one of them; a Both store can sell products and services.
 */
enum SuperCategoryType: string
{
    use HasOptions;

    case Product = 'product';
    case Service = 'service';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Product',
            self::Service => 'Services',
            self::Both => 'Both',
        };
    }

    /** Whether a store of this type takes bookings. */
    public function sellsServices(): bool
    {
        return $this !== self::Product;
    }

    /** Whether a store of this type sells physical items. */
    public function sellsProducts(): bool
    {
        return $this !== self::Service;
    }

    /** The item kind a one-type store is locked to; null for Both. */
    public function presetKind(): ?ItemKind
    {
        return match ($this) {
            self::Product => ItemKind::Product,
            self::Service => ItemKind::Service,
            self::Both => null,
        };
    }
}
