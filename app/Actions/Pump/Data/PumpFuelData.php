<?php

declare(strict_types=1);

namespace App\Actions\Pump\Data;

use App\Enums\PumpFuelType;

final readonly class PumpFuelData
{
    public function __construct(
        public PumpFuelType $fuel,
        public int $pricePaise,
        public bool $isAvailable,
    ) {}
}
