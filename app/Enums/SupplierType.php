<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** What kind of supplier a trader is. */
enum SupplierType: string
{
    use HasOptions;

    case Wholesaler = 'wholesaler';
    case Farmer = 'farmer';
    case Distributor = 'distributor';

    public function label(): string
    {
        return match ($this) {
            self::Wholesaler => 'Wholesaler',
            self::Farmer => 'Farmer / Producer',
            self::Distributor => 'Distributor',
        };
    }
}
