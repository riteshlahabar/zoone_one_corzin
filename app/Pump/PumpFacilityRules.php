<?php

declare(strict_types=1);

namespace App\Pump;

use App\Actions\Pump\Data\PumpFacilityData;
use App\Enums\PumpFacilityStatus;
use App\Enums\PumpFacilityType;

/** One facility as typed, in the seller's form and import. */
final class PumpFacilityRules
{
    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'facility' => ['bail', 'required', PumpInput::oneOf(PumpFacilityType::class)],
            $prefix.'availability' => ['bail', 'required', PumpInput::oneOf(PumpFacilityStatus::class)],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        return [
            $prefix.'facility.required' => 'Choose the facility.',
            $prefix.'availability.required' => 'Choose Available, Not available or Temporarily closed.',
        ];
    }

    /** @param  array<string, mixed>  $row  checked by rules() */
    public static function data(array $row): PumpFacilityData
    {
        return new PumpFacilityData(
            facility: PumpInput::pick(PumpFacilityType::class, $row['facility']) ?? throw new \LogicException('An unchecked facility.'),
            status: PumpInput::pick(PumpFacilityStatus::class, $row['availability']) ?? throw new \LogicException('An unchecked status.'),
        );
    }
}
