<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Parts;

use App\Actions\Pump\SavePlacePumpAction;
use App\Enums\PumpChargerType;
use App\Enums\PumpDetail;
use App\Enums\PumpFacilityStatus;
use App\Enums\PumpFacilityType;
use App\Enums\PumpFuelType;
use App\Exceptions\PumpRefusedException;
use App\Livewire\Crud\Config\Field;
use App\Models\Place;
use App\Models\PumpCharger;
use App\Pump\PumpChargerRules;
use App\Pump\PumpFacilityRules;
use App\Pump\PumpFuelRules;
use App\Pump\PumpInput;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use App\Support\IstDate;
use RuntimeException;

/**
 * A petrol pump in the place form: fuel prices, EV chargers and facilities,
 * the same as a seller fills in. A fuel without a price and a facility without
 * a choice are not on the place.
 */
final class PumpPart implements PlacePart
{
    private const FUELS = 'pump_fuels';

    private const CHARGERS = 'pump_chargers';

    private const FACILITIES = 'pump_facilities';

    public function __construct(
        private readonly PumpDetailRepositoryContract $details,
        private readonly SavePlacePumpAction $savePump,
    ) {}

    public function lists(): array
    {
        return [self::CHARGERS => ['noun' => 'EV charger', 'max' => PumpInput::MAX_CHARGERS]];
    }

    public function sections(array $form): array
    {
        return [
            ['title' => 'Fuel prices', 'fields' => $this->fuelFields($form), 'icon' => 'fa-solid fa-gas-pump',
                'description' => 'Leave a price empty when the pump does not sell that fuel. The time of the price is saved by itself.'],
            ['title' => 'EV chargers', 'icon' => 'fa-solid fa-charging-station',
                'fields' => PartRows::fields(self::CHARGERS, 'EV charger', $form[self::CHARGERS] ?? [], $this->chargerFields(...))],
            ['title' => 'Facilities', 'fields' => $this->facilityFields(), 'icon' => 'fa-solid fa-list-check'],
        ];
    }

    public function blank(): array
    {
        return [
            self::FUELS => array_fill_keys(PumpFuelType::values(), ['price' => '', 'availability' => '1', 'priced_at' => '']),
            self::FACILITIES => array_fill_keys(PumpFacilityType::values(), ''),
        ];
    }

    public function blankRow(string $list): array
    {
        return ['type' => '', 'power_kw' => '', 'connector' => '', 'typical_use' => '', 'availability' => '1'];
    }

    public function load(Place $place): array
    {
        $values = $this->blank();
        $rows = fn (PumpDetail $what) => $this->details->rows($what, PumpOwner::place($place))->orderBy('id')->get();

        foreach ($rows(PumpDetail::Fuel) as $fuel) {
            $values[self::FUELS][$fuel->fuel->value] = [
                'price' => $fuel->price()->toRupees(),
                'availability' => (string) (int) $fuel->is_available,
                'priced_at' => IstDate::dateTime($fuel->priced_at),
            ];
        }

        foreach ($rows(PumpDetail::Facility) as $facility) {
            $values[self::FACILITIES][$facility->facility->value] = $facility->status->value;
        }

        $values[self::CHARGERS] = $rows(PumpDetail::Charger)->map(fn (PumpCharger $charger): array => [
            'id' => (int) $charger->id,
            'type' => $charger->type->value,
            'power_kw' => $charger->power(),
            'connector' => $charger->connector,
            'typical_use' => (string) $charger->typical_use,
            'availability' => (string) (int) $charger->is_available,
        ])->all();

        return $values;
    }

    public function rules(array $form): array
    {
        return [
            'form.'.self::FUELS.'.*.price' => PumpFuelRules::price('nullable'),
            'form.'.self::FUELS.'.*.availability' => ['bail', 'required', PumpInput::saysAvailable()],
            'form.'.self::CHARGERS => ['array', 'max:'.PumpInput::MAX_CHARGERS],
            ...PumpChargerRules::rules('form.'.self::CHARGERS.'.*.'),
            'form.'.self::FACILITIES.'.*' => ['nullable', PumpInput::oneOf(PumpFacilityStatus::class)],
        ];
    }

    public function messages(array $form): array
    {
        return [
            ...PumpFuelRules::messages('form.'.self::FUELS.'.*.'),
            'form.'.self::CHARGERS.'.max' => 'A pump can have at most '.PumpInput::MAX_CHARGERS.' EV chargers.',
            ...PumpChargerRules::messages('form.'.self::CHARGERS.'.*.'),
        ];
    }

    public function save(Place $place, array $form, array $removed): void
    {
        try {
            $this->savePump->handle($place, $this->fuels($form), $this->chargers($form), $removed[self::CHARGERS] ?? [], $this->facilities($form));
        } catch (PumpRefusedException $e) {
            // The place form shows a plain RuntimeException as our own refusal.
            throw new RuntimeException($e->getMessage(), previous: $e);
        }
    }

    /**
     * @param  array<string, mixed>  $form
     * @return list<Field>
     */
    private function fuelFields(array $form): array
    {
        $fields = [];

        foreach (PumpFuelType::cases() as $fuel) {
            $path = self::FUELS.'.'.$fuel->value;
            $pricedAt = (string) ($form[self::FUELS][$fuel->value]['priced_at'] ?? '');
            $fields[] = Field::money("{$path}.price", $fuel->label())->width(3)
                ->hint("For one {$fuel->unit()}.".($pricedAt === '' ? '' : " Last price update: {$pricedAt}."));
            $fields[] = Field::select("{$path}.availability", 'Availability', PumpInput::AVAILABILITY)->width(3);
        }

        return $fields;
    }

    /** @return list<Field> */
    private function chargerFields(string $path): array
    {
        return [
            Field::select("{$path}.type", 'Type', PumpChargerType::options())->required()->width(4)->placeholder('Choose…'),
            Field::number("{$path}.power_kw", 'Power')->required()->width(4)->suffix('kW')->step('0.1')->placeholder('7.4'),
            Field::text("{$path}.connector", 'Connector')->required()->width(4)->placeholder('Type 2, CCS2'),
            Field::text("{$path}.typical_use", 'Typical use')->width(8),
            Field::select("{$path}.availability", 'Availability', PumpInput::AVAILABILITY)->required()->width(4),
        ];
    }

    /** @return list<Field> */
    private function facilityFields(): array
    {
        return array_map(fn (PumpFacilityType $facility): Field => Field::select(self::FACILITIES.'.'.$facility->value, $facility->label(), PumpFacilityStatus::options())
            ->width(3)->placeholder('Not shown'), PumpFacilityType::cases());
    }

    private function fuels(array $form): array
    {
        $fuels = [];

        // By our own list of fuels: the keys of the form come from the browser.
        foreach (PumpFuelType::cases() as $fuel) {
            $typed = (array) ($form[self::FUELS][$fuel->value] ?? []);

            if (trim((string) ($typed['price'] ?? '')) !== '') {
                $fuels[] = PumpFuelRules::data(['fuel' => $fuel->value] + $typed);
            }
        }

        return $fuels;
    }

    private function chargers(array $form): array
    {
        return array_map(fn (array $row): array => ['id' => ((int) ($row['id'] ?? 0)) ?: null, 'data' => PumpChargerRules::data($row)],
            array_values($form[self::CHARGERS] ?? []));
    }

    private function facilities(array $form): array
    {
        $facilities = [];

        foreach (PumpFacilityType::cases() as $facility) {
            $status = (string) ($form[self::FACILITIES][$facility->value] ?? '');

            if ($status !== '') {
                $facilities[] = PumpFacilityRules::data(['facility' => $facility->value, 'availability' => $status]);
            }
        }

        return $facilities;
    }
}
