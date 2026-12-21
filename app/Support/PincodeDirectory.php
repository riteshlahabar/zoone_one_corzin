<?php

declare(strict_types=1);

namespace App\Support;

use LogicException;

/**
 * Post-office rows in, one row per pincode out.
 *
 * The government directory lists every post office, so a pincode repeats with
 * different districts and points, some wrong. Per pincode:
 *   state           what most of its post offices say
 *   city            what most of its post offices in that state say
 *   location        the post office nearest the middle (median) of them, so
 *                   one wrong point does not move the pincode; null when no
 *                   office has a point inside India
 *
 * Points are kept packed (16 bytes each): about 165,000 offices fit in a few
 * MB, which shared hosting can spare.
 */
final class PincodeDirectory
{
    /** India, islands included. Anything outside is a typing mistake or 0,0. */
    private const LAT = [6.0, 38.0];

    private const LNG = [68.0, 98.0];

    /** @var array<int, array<string, int>> pincode => "State|City" => offices */
    private array $places = [];

    /** @var array<int, string> pincode => packed lat, lng pairs */
    private array $points = [];

    /** @var array<string, int> state names that are not a state or territory => rows */
    private array $unknownStates = [];

    private int $skipped = 0;

    /** @param array{pincode: string, lat: string, lng: string, city: string, state: string} $row */
    public function add(array $row): void
    {
        $pincode = Pincode::normalise($row['pincode']);
        $city = PlaceName::tidy($row['city']);
        $state = IndianStates::canonical(mb_scrub($row['state']));

        if ($state === null) {
            $name = mb_substr(trim(mb_scrub($row['state'])), 0, 40);
            $this->unknownStates[$name === '' ? '(blank)' : $name] ??= 0;
            $this->unknownStates[$name === '' ? '(blank)' : $name]++;
        }

        // Skipped, not guessed at: the pincode is the key, and one wrong row
        // would shadow a real one.
        if (! Pincode::isValid($pincode) || $state === null || $city === '' || $city === 'Na') {
            $this->skipped++;

            return;
        }

        $place = $state.'|'.$city;
        $this->places[$pincode][$place] = ($this->places[$pincode][$place] ?? 0) + 1;

        if ($this->isInIndia($row['lat'], $row['lng'])) {
            $this->points[$pincode] = ($this->points[$pincode] ?? '').pack('d2', (float) $row['lat'], (float) $row['lng']);
        }
    }

    /** @return iterable<array{pincode: string, lat: ?float, lng: ?float, city: string, state: string}> */
    public function rows(): iterable
    {
        foreach ($this->places as $pincode => $offices) {
            [$state, $city] = $this->placeOf($offices);
            [$lat, $lng] = $this->middle($this->points[$pincode] ?? '');

            yield ['pincode' => (string) $pincode, 'lat' => $lat, 'lng' => $lng, 'city' => $city, 'state' => $state];
        }
    }

    /**
     * State first, then the city within it: on a state border the offices of
     * one state may be split over more districts than those of the other.
     *
     * @param  array<string, int>  $offices  "State|City" => offices
     * @return array{0: string, 1: string}
     */
    private function placeOf(array $offices): array
    {
        $states = [];

        foreach ($offices as $place => $count) {
            $state = strstr($place, '|', true);
            $states[$state] = ($states[$state] ?? 0) + $count;
        }

        arsort($states);
        arsort($offices);
        $state = (string) array_key_first($states);

        foreach (array_keys($offices) as $place) {
            if (str_starts_with($place, $state.'|')) {
                return [$state, substr($place, strlen($state) + 1)];
            }
        }

        throw new LogicException("No city for {$state}.");
    }

    public function skipped(): int
    {
        return $this->skipped;
    }

    /** @return array<string, int> */
    public function unknownStates(): array
    {
        return $this->unknownStates;
    }

    private function isInIndia(string $lat, string $lng): bool
    {
        return is_numeric($lat) && is_numeric($lng)
            && (float) $lat >= self::LAT[0] && (float) $lat <= self::LAT[1]
            && (float) $lng >= self::LNG[0] && (float) $lng <= self::LNG[1];
    }

    /** @return array{0: ?float, 1: ?float} */
    private function middle(string $packed): array
    {
        if ($packed === '') {
            return [null, null];
        }

        /** @var list<array{0: float, 1: float}> $points */
        $points = array_chunk(array_values((array) unpack('d*', $packed)), 2);
        $lat = $this->median(array_column($points, 0));
        $lng = $this->median(array_column($points, 1));

        usort($points, fn (array $a, array $b): int => (($a[0] - $lat) ** 2 + ($a[1] - $lng) ** 2)
            <=> (($b[0] - $lat) ** 2 + ($b[1] - $lng) ** 2));

        return $points[0];
    }

    /** @param list<float> $values */
    private function median(array $values): float
    {
        sort($values);

        return $values[intdiv(count($values) - 1, 2)];
    }
}
