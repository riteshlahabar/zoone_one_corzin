<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Pincode\FillStoreLocationsAction;
use App\Actions\Pincode\LoadOfficialPincodesAction;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\SellerCoverageRepositoryContract;
use App\Support\IndianStates;
use App\Support\PincodeDirectory;
use Illuminate\Console\Command;

/**
 * Loads the real pincode dataset from a CSV.
 *
 * A command rather than a seeder because India has roughly 19,000 pincodes:
 * that is data, and data does not belong in a PHP file under version control.
 * `PincodeSeeder` carries only the handful of rows development and the tests
 * need; this replaces them with the real thing.
 *
 * Expected header, in any column order:
 *
 *   pincode,lat,lng,city,state
 *
 * or the government "All India Pincode Directory" CSV from data.gov.in as
 * downloaded (pincode, district, statename, latitude, longitude, plus
 * columns it ignores). It lists one row per post office; PincodeDirectory
 * says how one city and one location are chosen per pincode. A pincode with
 * no usable coordinates ("NA") is listed without a location.
 *
 * Idempotent — it upserts on the pincode, so a corrected dataset can be run
 * over the top of an older one without clearing the table first. Afterwards
 * every store that had no map location gets the one of its pincode, and the
 * command names what still reaches nobody: states without a pincode, and
 * cities stores chose that the new list calls something else.
 */
final class ImportPincodes extends Command
{
    protected $signature = 'pincodes:import {file : Path to a CSV with pincode,lat,lng,city,state}';

    protected $description = 'Import pincode centroids from a CSV file';

    /**
     * Our names first, then the "All India Pincode Directory" names
     * (data.gov.in): district is the city, statename the state.
     */
    private const HEADER_ALIASES = [
        'pincode' => ['pincode'],
        'lat' => ['lat', 'latitude'],
        'lng' => ['lng', 'longitude', 'long'],
        'city' => ['city', 'district', 'districtname'],
        'state' => ['state', 'statename'],
    ];

    public function handle(LoadOfficialPincodesAction $load, FillStoreLocationsAction $stores): int
    {
        $path = (string) $this->argument('file');

        if (! is_readable($path)) {
            $this->error("Cannot read {$path}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            $this->error("Cannot open {$path}");

            return self::FAILURE;
        }

        $header = fgetcsv($handle, escape: '');

        if (! is_array($header)) {
            fclose($handle);
            $this->error('The file is empty.');

            return self::FAILURE;
        }

        $columns = $this->columnMap($header);

        if ($columns === null) {
            fclose($handle);
            $this->error('The header must contain pincode, lat, lng, city and state.');

            return self::FAILURE;
        }

        $directory = new PincodeDirectory;

        while (($row = fgetcsv($handle, escape: '')) !== false) {
            $directory->add(array_map(fn (int $index): string => (string) ($row[$index] ?? ''), $columns));
        }

        fclose($handle);

        $imported = $load->handle($directory);
        $this->info("Imported {$imported} pincodes. Skipped {$directory->skipped()} unusable rows.");

        foreach ($directory->unknownStates() as $name => $rows) {
            $this->warn("Not a state or union territory: {$name} ({$rows} rows skipped).");
        }

        $this->line('Total in table: '.app(PincodeRepositoryContract::class)->count());
        $this->line('Stores given a map location: '.$stores->handle());
        $this->reportGaps();

        return self::SUCCESS;
    }

    private function reportGaps(): void
    {
        $states = array_diff(IndianStates::ALL, app(PincodeRepositoryContract::class)->states());

        if ($states !== []) {
            $this->warn('No pincode in the list for: '.implode(', ', $states).'. A store that chose one of these reaches nobody there.');
        }

        $cities = app(SellerCoverageRepositoryContract::class)->citiesWithoutPincodes();

        if ($cities !== []) {
            $this->warn('Chosen by stores, but no longer a city in the list: '.implode('; ', $cities).'. Those stores should choose the district instead.');
        }
    }

    /**
     * @param  list<string>  $header
     * @return array{pincode: int, lat: int, lng: int, city: int, state: int}|null
     */
    private function columnMap(array $header): ?array
    {
        $positions = [];

        foreach ($header as $index => $name) {
            // Strip a UTF-8 BOM: the government CSV starts with one.
            $positions[strtolower(trim(str_replace("\u{FEFF}", '', (string) $name)))] = $index;
        }

        $map = [];

        foreach (self::HEADER_ALIASES as $column => $aliases) {
            foreach ($aliases as $alias) {
                if (array_key_exists($alias, $positions)) {
                    $map[$column] = $positions[$alias];

                    break;
                }
            }

            if (! array_key_exists($column, $map)) {
                return null;
            }
        }

        /** @var array{pincode: int, lat: int, lng: int, city: int, state: int} $map */
        return $map;
    }
}
