<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Who caused a seller account event. */
enum SellerEventActor: string
{
    use HasOptions;

    case Admin = 'admin';
    case System = 'system';
    case Seller = 'seller';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::System => 'System',
            self::Seller => 'Seller',
        };
    }
}
