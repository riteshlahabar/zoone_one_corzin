<?php

declare(strict_types=1);

namespace App\Pump;

use App\Actions\Pump\Data\PumpChargerData;
use App\Actions\Pump\SavePumpChargerAction;
use App\Enums\PumpChargerType;

/** One EV charger as typed: shared by the seller's form and import and the admin's place form. */
final class PumpChargerRules
{
    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'type' => ['bail', 'required', PumpInput::oneOf(PumpChargerType::class)],
            $prefix.'power_kw' => ['bail', 'required', 'numeric', 'decimal:0,1',
                'between:'.SavePumpChargerAction::MIN_POWER.','.SavePumpChargerAction::MAX_POWER],
            $prefix.'connector' => ['bail', 'required', 'string', 'max:'.SavePumpChargerAction::MAX_CONNECTOR],
            $prefix.'typical_use' => ['bail', 'nullable', 'string', 'max:'.SavePumpChargerAction::MAX_USE],
            $prefix.'availability' => ['bail', 'required', PumpInput::saysAvailable()],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        $power = 'Enter the power in kW with at most 1 decimal, such as 7.4 or 60.';

        return [
            $prefix.'type.required' => 'Choose AC or DC fast.',
            $prefix.'power_kw.required' => $power,
            $prefix.'power_kw.numeric' => $power,
            $prefix.'power_kw.decimal' => $power,
            $prefix.'power_kw.between' => 'Enter a power from '.SavePumpChargerAction::MIN_POWER.' to '.SavePumpChargerAction::MAX_POWER.' kW.',
            $prefix.'connector.required' => 'Enter the connector, such as Type 2 or CCS2.',
            $prefix.'connector.max' => 'Keep the connector to '.SavePumpChargerAction::MAX_CONNECTOR.' characters or fewer.',
            $prefix.'typical_use.max' => 'Keep the typical use to '.SavePumpChargerAction::MAX_USE.' characters or fewer.',
            $prefix.'availability.required' => 'Choose Available or Not available.',
        ];
    }

    /** @param  array<string, mixed>  $row  checked by rules() */
    public static function data(array $row): PumpChargerData
    {
        $use = trim((string) ($row['typical_use'] ?? ''));

        return new PumpChargerData(
            type: PumpInput::pick(PumpChargerType::class, $row['type']) ?? throw new \LogicException('An unchecked charger type.'),
            powerKw: (float) $row['power_kw'],
            connector: trim((string) $row['connector']),
            // The export writes a dash for an empty cell.
            typicalUse: $use === '' || $use === '—' ? null : $use,
            isAvailable: PumpInput::available($row['availability']) === true,
        );
    }
}
