<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Livewire\Concerns;

use App\Actions\Place\Data\PlaceData;
use App\Actions\Place\SavePlaceAction;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Places\OpeningHoursText;
use App\Places\PlaceType;
use App\Places\PriceRange;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Support\IndianStates;
use App\Support\TradingHours;
use InvalidArgumentException;
use Modules\Admin\Place\Livewire\PlaceRules;

/**
 * Import for the places list. A row with the ID of a place updates it and
 * keeps its photos; a row without one adds a place, which stays inactive
 * until the admin adds its main photo, because a file cannot carry pictures.
 */
trait ImportsPlaces
{
    use WithCrudImport;

    /** What the export writes for an empty value. */
    private const EMPTY = '—';

    private function withImport(TableConfig $config): TableConfig
    {
        $sample = ['name' => 'City Care Hospital', 'type' => 'Hospital', 'sub_type' => 'Multi-speciality', 'short_description' => 'Emergency care, day and night.',
            'about' => '', 'price_range' => 'Moderate', 'facilities' => 'Parking, Wheelchair access', 'phone' => '02025531234', 'email' => '', 'whatsapp' => '',
            'address_line' => '12 Station Road', 'area' => 'Shivajinagar', 'city' => 'Pune', 'landmark' => '', 'district' => 'Pune', 'state' => 'Maharashtra',
            'pincode' => '411005', 'lat' => '18.5308', 'lng' => '73.8475', 'is_active' => 'yes'];

        return $config
            ->importable([...array_keys(PlaceRules::details()), 'is_active', ...self::hourColumns()], optional: ['id'])
            ->importSample([...$sample, ...array_fill_keys(self::hourColumns(), 'Open 24 hours')])
            ->importNotes([
                'facilities' => 'Separate them with commas.',
                'is_active' => 'A new place stays inactive until you add its main photo on the Edit screen.',
                ...array_fill_keys(self::hourColumns(), 'e.g. 09:00-21:00, Closed or Open 24 hours. Fill all seven days, or none.'),
            ]);
    }

    /** @return array<int, string> ISO weekday => "monday_hours" */
    private static function hourColumns(): array
    {
        return array_map(fn (string $day): string => strtolower($day).'_hours', TradingHours::DAY_NAMES);
    }

    protected function importRules(): array
    {
        $rules = PlaceRules::details();
        // The export writes the words, so both the word and the stored value are read.
        $rules['type'] = ['required', 'in:'.implode(',', [...array_keys(PlaceType::options()), ...array_values(PlaceType::options())])];
        $rules['price_range'] = ['nullable', 'in:'.implode(',', [...array_keys(PriceRange::options()), ...array_values(PriceRange::options())])];
        $rules['is_active'] = ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'];
        $rules['id'] = ['nullable', 'integer', 'min:1'];

        foreach (self::hourColumns() as $column) {
            $rules[$column] = ['nullable', 'regex:'.OpeningHoursText::PATTERN];
        }

        foreach ($rules as $column => $list) {
            if ($list[0] === 'nullable') {
                $rules[$column] = ['exclude_if:'.$column.','.self::EMPTY, ...$list];
            }
        }

        return $rules;
    }

    protected function importMessages(): array
    {
        $messages = [...PlaceRules::detailMessages(), 'is_active.in' => 'Active must be yes or no.', 'id.integer' => 'The ID must be the number from an exported file, or blank.'];
        $messages['lat.required'] = 'Enter the latitude, e.g. 18.5204303.';
        $messages['lng.required'] = 'Enter the longitude, e.g. 73.8567437.';

        foreach (self::hourColumns() as $weekday => $column) {
            $messages["{$column}.regex"] = 'Write '.TradingHours::DAY_NAMES[$weekday].'\'s hours as 09:00-21:00, Closed or Open 24 hours.';
        }

        return $messages;
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $withoutPhoto = 0;

        foreach ($rows as $index => $row) {
            try {
                $withoutPhoto += $this->importRow($row) ? 0 : 1;
            } catch (InvalidArgumentException $e) {
                throw ImportRefusal::atRow($index, $e);
            }
        }

        if ($withoutPhoto > 0) {
            session()->flash('warning', count($rows).' '.str('place')->plural(count($rows))." imported. {$withoutPhoto} without a main photo: add one on the Edit screen, then activate the place.");
        }

        return count($rows);
    }

    /** @return bool whether the place has a main photo */
    private function importRow(array $row): bool
    {
        $id = trim((string) ($row['id'] ?? ''));
        $place = $id === '' ? null : app(PlaceRepositoryContract::class)->find((int) $id);

        if ($id !== '' && $place === null) {
            throw new InvalidArgumentException("There is no place with the ID {$id}. Leave the ID blank to add a new place.");
        }

        $saved = app(SavePlaceAction::class)->handle(PlaceData::fromArray([
            ...$row,
            'type' => $this->valueFor(PlaceType::options(), (string) $row['type']),
            'price_range' => $this->valueFor(PriceRange::options(), (string) ($row['price_range'] ?? '')),
            'state' => IndianStates::canonical((string) $row['state']) ?? $row['state'],
            'is_active' => ! in_array(strtolower(trim((string) ($row['is_active'] ?? ''))), ['0', 'no', 'false'], true),
            ...$this->hoursFrom($row),
        ]), $place);

        return filled($saved->image_path);
    }

    /** @return array<string, string|bool> mon_opens, mon_closes, mon_closed … */
    private function hoursFrom(array $row): array
    {
        $given = array_filter(array_map(fn (string $column): string => trim((string) ($row[$column] ?? '')), self::hourColumns()), filled(...));

        if ($given !== [] && count($given) !== count(self::hourColumns())) {
            throw new InvalidArgumentException('Fill the hours of all seven days, or leave them all blank.');
        }

        $values = [];

        foreach ($given as $weekday => $text) {
            $day = OpeningHoursText::parse($text);

            if ($day['opens'] !== '' && $day['opens'] === $day['closes']) {
                throw new InvalidArgumentException(TradingHours::DAY_NAMES[$weekday].'\'s closing time cannot be the same as its opening time.');
            }

            foreach ($day as $part => $value) {
                $values[PlaceData::DAYS[$weekday].'_'.$part] = $value;
            }
        }

        return $values;
    }

    /** @param  array<string, string>  $options  value => label */
    private function valueFor(array $options, string $typed): string
    {
        return isset($options[$typed]) ? $typed : (string) array_search($typed, $options, true);
    }
}
