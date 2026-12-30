<?php

declare(strict_types=1);

namespace App\Actions\Pump\Data;

use App\Enums\PumpChargerType;

final readonly class PumpChargerData
{
    public function __construct(
        public PumpChargerType $type,
        public float $powerKw,
        public string $connector,
        public ?string $typicalUse,
        public bool $isAvailable,
    ) {}
}
