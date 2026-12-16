<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

/**
 * Where a store wants to sell, as picked on the Sales coverage screen.
 *
 * No seller id here: the Action is handed the signed-in store, so a posted
 * payload cannot name someone else's coverage.
 */
final readonly class SalesCoverageData
{
    /**
     * @param  list<string>  $states
     * @param  list<array{state: string, city: string}>  $cities
     * @param  list<string>  $pincodes
     * @param  array<array-key, array{city: string, state: string}>  $newPlaces  pincode => where it is, for pincodes the list does not hold yet
     */
    public function __construct(
        public bool $allIndia,
        public array $states,
        public array $cities,
        public array $pincodes,
        public array $newPlaces = [],
    ) {}

    /**
     * Cities arrive as "State|City" keys, the way the screen holds them.
     *
     * @param  array<int, mixed>  $states
     * @param  array<int, mixed>  $cityKeys
     * @param  array<int, mixed>  $pincodes
     * @param  array<array-key, array{city: string, state: string}>  $newPlaces
     */
    public static function fromInput(bool $allIndia, array $states, array $cityKeys, array $pincodes, array $newPlaces = []): self
    {
        $cities = [];

        foreach (array_unique(array_map('strval', $cityKeys)) as $key) {
            [$state, $city] = array_pad(explode('|', $key, 2), 2, '');
            $cities[] = ['state' => trim($state), 'city' => trim($city)];
        }

        return new self(
            allIndia: $allIndia,
            states: array_values(array_unique(array_map(fn ($s) => trim((string) $s), $states))),
            cities: $cities,
            pincodes: array_values(array_unique(array_map(fn ($p) => trim((string) $p), $pincodes))),
            newPlaces: $newPlaces,
        );
    }
}
