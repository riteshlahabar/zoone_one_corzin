<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire\Concerns;

use App\Enums\FacilityIcon;
use App\Livewire\Crud\Config\Field;
use App\Lodging\Facility;
use Livewire\Attributes\Locked;

/**
 * The Facilities section of the room type form and of a lodge's Storefront
 * form: rows with a name and an icon, added and removed one by one. As the
 * rooms (NamesRooms), a row is known by its key, not by its place.
 */
trait ListsFacilities
{
    /** @var array<string, mixed> row key => the name typed */
    public array $facilityNames = [];

    /** @var array<string, mixed> row key => key of a FacilityIcon, empty until one is chosen */
    public array $facilityIcons = [];

    #[Locked]
    public int $facilityCounter = 0;

    public function addFacility(): void
    {
        if (count($this->facilityNames) < Facility::MAX) {
            $this->dispatch('lodging-facility-added', field: 'facility-'.$this->newFacilityRow());
        }
    }

    public function removeFacility(string $key): void
    {
        unset($this->facilityNames[$key], $this->facilityIcons[$key]);
        $this->resetValidation(['facilityNames.'.$key, 'facilityIcons.'.$key, 'facilityNames']);
    }

    public function chooseFacilityIcon(string $key, string $icon): void
    {
        if (array_key_exists($key, $this->facilityNames)) {
            $this->facilityIcons[$key] = $icon;
            $this->resetValidation('facilityIcons.'.$key);
        }
    }

    /** The icon of a row, for the view. */
    public function facilityIcon(string $key): ?FacilityIcon
    {
        $icon = $this->facilityIcons[$key] ?? null;

        return is_string($icon) ? FacilityIcon::tryFrom($icon) : null;
    }

    private function facilitiesField(string $label): Field
    {
        return Field::view('facilities', $label, 'seller-lodging::facilities-field')
            ->errorPrefixes('facilityNames', 'facilityIcons.');
    }

    /** @param  array<mixed>|null  $stored */
    private function loadFacilities(?array $stored): void
    {
        foreach (Facility::listOf($stored) as $facility) {
            $this->newFacilityRow($facility->name, $facility->icon->value);
        }
    }

    private function newFacilityRow(string $name = '', string $icon = ''): string
    {
        $key = 'f'.(++$this->facilityCounter);
        $this->facilityNames[$key] = $name;
        $this->facilityIcons[$key] = $icon;

        return $key;
    }

    /** @return array<string, list<string>> row by row, so the first message is the first on screen */
    private function facilityRules(): array
    {
        $rules = ['facilityNames' => ['array', 'max:'.Facility::MAX]];

        foreach (array_keys($this->facilityNames) as $key) {
            $rules['facilityIcons.'.$key] = ['bail', 'required', 'string', 'in:'.implode(',', FacilityIcon::values())];
            $rules['facilityNames.'.$key] = ['bail', 'required', 'string', 'max:'.Facility::NAME_LENGTH];
        }

        // Joined to each name above; only a rule with a * compares the rows.
        return [...$rules, 'facilityNames.*' => ['distinct:ignore_case']];
    }

    /** @return array<string, string> */
    private function facilityMessages(): array
    {
        return [
            'facilityNames.max' => 'List at most '.Facility::MAX.' facilities.',
            'facilityNames.*.required' => 'Enter the facility name, or remove this facility.',
            'facilityNames.*.string' => 'Enter the facility name, such as Free Wi-Fi.',
            'facilityNames.*.max' => 'Keep each facility to '.Facility::NAME_LENGTH.' characters or fewer.',
            'facilityNames.*.distinct' => 'This facility is listed twice.',
            'facilityIcons.*.required' => 'Choose an icon.',
            'facilityIcons.*.string' => 'Choose an icon from the list.',
            'facilityIcons.*.in' => 'Choose an icon from the list.',
        ];
    }

    /** @return list<array{name: string, icon: string}> validated, in the order on screen */
    private function typedFacilities(): array
    {
        $facilities = [];

        foreach ($this->facilityNames as $key => $name) {
            $facilities[] = ['name' => trim((string) $name), 'icon' => (string) ($this->facilityIcons[$key] ?? '')];
        }

        return $facilities;
    }

    /** The error key of the row a refusal's facilities.{index} means. */
    private function facilityRowAt(string $field): string
    {
        $key = array_keys($this->facilityNames)[(int) substr($field, strlen('facilities.'))] ?? null;

        return $key === null ? 'facilityNames' : 'facilityNames.'.$key;
    }
}
