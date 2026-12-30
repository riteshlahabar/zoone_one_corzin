<?php

declare(strict_types=1);

namespace App\Actions\Pump\Data;

use App\Enums\PumpFacilityStatus;
use App\Enums\PumpFacilityType;

final readonly class PumpFacilityData
{
    public function __construct(
        public PumpFacilityType $facility,
        public PumpFacilityStatus $status,
    ) {}
}
