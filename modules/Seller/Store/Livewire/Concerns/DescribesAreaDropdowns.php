<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire\Concerns;

use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\IndianStates;
use Illuminate\Support\Str;

/**
 * Delivery Areas: what the State, City and Pincode dropdowns list, and what
 * each shows when closed. Cities are read only for the ticked states and
 * pincodes only for the ticked cities, never the whole list.
 *
 * A ticked city the list no longer holds (an import renamed it) stays in its
 * state's group, marked, and is named in a notice, so the seller can untick
 * it and choose its district.
 */
trait DescribesAreaDropdowns
{
    /**
     * @return array{states: array<string, mixed>, cities: array<string, mixed>, pincodes: array<string, mixed>, gone: list<string>}
     */
    private function areaDropdowns(): array
    {
        $list = app(PincodeRepositoryContract::class);
        $states = array_values(array_intersect(IndianStates::ALL, $this->states));
        $citiesOf = $list->citiesOfStates($states);
        $cityGroups = [];
        $gone = [];

        foreach ($states as $state) {
            $options = [];

            foreach ($citiesOf[$state] ?? [] as $city) {
                $options[$state.'|'.$city] = $city;
            }

            foreach ($this->cities as $pick) {
                if (Str::before($pick, '|') === $state && ! isset($options[$pick])) {
                    $options[$pick] = Str::after($pick, '|').' (no longer in our list)';
                    $gone[] = Str::after($pick, '|').', '.$state;
                }
            }

            $cityGroups[] = ['key' => $state, 'label' => $state, 'options' => $options, 'all' => in_array($state, $this->allCities, true)];
        }

        $pincodesOf = [];

        foreach ($list->pincodesOfCities(array_map($this->placeOf(...), $this->cities)) as $row) {
            $city = $row['state'].'|'.$row['city'];
            $pincodesOf[$city][$city.'|'.$row['pincode']] = $row['pincode'].' · '.$row['city'];
        }

        $pincodeGroups = array_map(fn (string $city): array => [
            'key' => $city, 'label' => Str::after($city, '|'), 'options' => $pincodesOf[$city] ?? [],
            'all' => in_array($city, $this->allPincodes, true),
        ], $this->cities);

        $everyStateWhole = $states !== [] && array_diff($states, $this->allCities) === [];

        return [
            'states' => $this->dropdown([['key' => '', 'label' => '', 'options' => IndianStates::options(), 'all' => false]],
                $this->states, 'Choose states', array_diff(IndianStates::ALL, $this->states) === []),
            'cities' => $this->dropdown($cityGroups, $this->cities, $states === [] ? 'Choose states first' : 'Choose cities'),
            'pincodes' => $this->dropdown($pincodeGroups, $this->pincodes, match (true) {
                $this->cities === [] && $everyStateWhole => 'All',
                $this->cities === [] => 'Choose cities first',
                default => 'Choose pincodes',
            }),
            'gone' => $gone,
        ];
    }

    /**
     * @param  list<array{key: string, label: string, options: array<string, string>, all: bool}>  $groups
     * @param  list<string>  $picked
     * @return array{groups: list<array<string, mixed>>, total: int, allTicked: bool, summary: string}
     */
    private function dropdown(array $groups, array $picked, string $empty, ?bool $allTicked = null): array
    {
        $allTicked ??= $groups !== [] && ! in_array(false, array_column($groups, 'all'), true);
        $total = array_sum(array_map(fn (array $group): int => count($group['options']), $groups));
        $picked = array_flip($picked);
        $parts = [];

        foreach ($allTicked ? [] : $groups as $group) {
            if ($group['all']) {
                $parts[] = 'All of '.$group['label'];

                continue;
            }

            foreach (array_keys($group['options']) as $value) {
                if (isset($picked[$value])) {
                    $parts[] = Str::afterLast((string) $value, '|');
                }
            }
        }

        return [
            'groups' => $groups,
            'total' => $total,
            'allTicked' => $allTicked,
            'summary' => $allTicked ? "All ({$total})" : ($parts === [] ? $empty : implode(', ', $parts)),
        ];
    }

    /** @return array{state: string, city: string} */
    private function placeOf(string $city): array
    {
        return ['state' => Str::before($city, '|'), 'city' => Str::after($city, '|')];
    }
}
