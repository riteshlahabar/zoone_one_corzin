<?php

declare(strict_types=1);

namespace App\Actions\Pump;

use App\Actions\Pump\Data\PumpChargerData;
use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Models\PumpCharger;
use App\Pump\PumpInput;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;

/** Adds or edits one EV charger of one pump. */
final class SavePumpChargerAction
{
    public const MIN_POWER = 0.5;

    public const MAX_POWER = 1000;

    public const MAX_CONNECTOR = 40;

    public const MAX_USE = 80;

    public function __construct(private readonly PumpDetailRepositoryContract $details) {}

    /**
     * @param  ?int  $id  null adds one
     *
     * @throws PumpRefusedException on `type`, `power_kw`, `connector` or `typical_use`
     */
    public function handle(PumpOwner $owner, PumpChargerData $data, ?int $id = null): PumpCharger
    {
        $this->assertFilledIn($data);

        if ($id === null && $this->details->rows(PumpDetail::Charger, $owner)->count() >= PumpInput::MAX_CHARGERS) {
            throw new PumpRefusedException('A pump can have at most '.PumpInput::MAX_CHARGERS.' EV chargers.', 'type');
        }

        $charger = $id === null ? new PumpCharger($owner->attributes()) : $this->details->find(PumpDetail::Charger, $owner, $id)
            ?? throw new PumpRefusedException('This EV charger no longer exists.', 'type');

        $charger->fill([
            'type' => $data->type,
            'power_kw' => $data->powerKw,
            'connector' => $data->connector,
            'typical_use' => $data->typicalUse,
            'is_available' => $data->isAvailable,
        ])->save();

        return $charger;
    }

    private function assertFilledIn(PumpChargerData $data): void
    {
        [$field, $refusal] = match (true) {
            $data->powerKw < self::MIN_POWER || $data->powerKw > self::MAX_POWER => ['power_kw', 'Enter a power from '.self::MIN_POWER.' to '.self::MAX_POWER.' kW.'],
            $data->connector === '' || mb_strlen($data->connector) > self::MAX_CONNECTOR => ['connector', 'Enter the connector in up to '.self::MAX_CONNECTOR.' characters.'],
            mb_strlen((string) $data->typicalUse) > self::MAX_USE => ['typical_use', 'Keep the typical use to '.self::MAX_USE.' characters or fewer.'],
            default => [null, null],
        };

        if ($field !== null) {
            throw new PumpRefusedException($refusal, $field);
        }
    }
}
