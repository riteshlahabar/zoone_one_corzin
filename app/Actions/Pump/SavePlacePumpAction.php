<?php

declare(strict_types=1);

namespace App\Actions\Pump;

use App\Actions\Pump\Data\PumpChargerData;
use App\Actions\Pump\Data\PumpFacilityData;
use App\Actions\Pump\Data\PumpFuelData;
use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Models\Place;
use App\Models\PumpFacility;
use App\Models\PumpFuel;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Saves the pump details of a place the admin added, all together. A fuel or
 * facility that is not given is taken off the place. Chargers are taken off by
 * id, so one added meanwhile in another window stays.
 */
final class SavePlacePumpAction
{
    public function __construct(
        private readonly PumpDetailRepositoryContract $details,
        private readonly SavePumpFuelAction $saveFuel,
        private readonly SavePumpChargerAction $saveCharger,
        private readonly SavePumpFacilityAction $saveFacility,
    ) {}

    /**
     * @param  list<PumpFuelData>  $fuels
     * @param  list<array{id: ?int, data: PumpChargerData}>  $chargers  an id that is not this place's adds a new one
     * @param  list<int>  $removedChargers
     * @param  list<PumpFacilityData>  $facilities
     *
     * @throws PumpRefusedException
     */
    public function handle(Place $place, array $fuels, array $chargers, array $removedChargers, array $facilities): void
    {
        $owner = PumpOwner::place($place);

        DB::transaction(function () use ($owner, $fuels, $chargers, $removedChargers, $facilities): void {
            $this->fuels($owner, $fuels);
            $this->details->rows(PumpDetail::Charger, $owner)->whereKey($removedChargers)->delete();

            foreach ($chargers as $charger) {
                $saved = $charger['id'] === null ? null : $this->details->find(PumpDetail::Charger, $owner, $charger['id']);
                $this->saveCharger->handle($owner, $charger['data'], $saved?->id);
            }

            $this->facilities($owner, $facilities);
        });
    }

    /** @param  list<PumpFuelData>  $fuels */
    private function fuels(PumpOwner $owner, array $fuels): void
    {
        $this->details->rows(PumpDetail::Fuel, $owner)
            ->whereNotIn('fuel', array_map(fn (PumpFuelData $data): string => $data->fuel->value, $fuels))->delete();
        $saved = $this->details->rows(PumpDetail::Fuel, $owner)->get()->keyBy(fn (PumpFuel $row): string => $row->fuel->value);

        foreach ($fuels as $data) {
            $this->saveFuel->handle($owner, $data, $saved->get($data->fuel->value)?->id);
        }
    }

    /** @param  list<PumpFacilityData>  $facilities */
    private function facilities(PumpOwner $owner, array $facilities): void
    {
        $this->details->rows(PumpDetail::Facility, $owner)
            ->whereNotIn('facility', array_map(fn (PumpFacilityData $data): string => $data->facility->value, $facilities))->delete();
        $saved = $this->details->rows(PumpDetail::Facility, $owner)->get()->keyBy(fn (PumpFacility $row): string => $row->facility->value);

        foreach ($facilities as $data) {
            $this->saveFacility->handle($owner, $data, $saved->get($data->facility->value)?->id);
        }
    }
}
