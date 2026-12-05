<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PincodeCentroid;
use App\Support\Pincode;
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
 * Idempotent — it upserts on the pincode, so a corrected dataset can be run
 * over the top of an older one without clearing the table first.
 */
final class ImportPincodes extends Command
{
    protected $signature = 'pincodes:import {file : Path to a CSV with pincode,lat,lng,city,state}';

    protected $description = 'Import pincode centroids from a CSV file';

    /** Rows per upsert. Shared hosting, so memory matters more than speed. */
    private const CHUNK = 500;

    public function handle(): int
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

        $header = fgetcsv($handle);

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

        $imported = 0;
        $skipped = 0;
        $batch = [];

        while (($row = fgetcsv($handle)) !== false) {
            $parsed = $this->parse($row, $columns);

            if ($parsed === null) {
                $skipped++;

                continue;
            }

            $batch[] = $parsed;

            if (count($batch) >= self::CHUNK) {
                $imported += $this->flush($batch);
                $batch = [];
            }
        }

        fclose($handle);

        $imported += $this->flush($batch);

        $this->info("Imported {$imported} pincodes. Skipped {$skipped} unusable rows.");
        $this->line('Total in table: '.PincodeCentroid::query()->count());

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $header
     * @return array{pincode: int, lat: int, lng: int, city: int, state: int}|null
     */
    private function columnMap(array $header): ?array
    {
        $positions = [];

        foreach ($header as $index => $name) {
            $positions[strtolower(trim((string) $name))] = $index;
        }

        foreach (['pincode', 'lat', 'lng', 'city', 'state'] as $required) {
            if (! array_key_exists($required, $positions)) {
                return null;
            }
        }

        return [
            'pincode' => $positions['pincode'],
            'lat' => $positions['lat'],
            'lng' => $positions['lng'],
            'city' => $positions['city'],
            'state' => $positions['state'],
        ];
    }

    /**
     * @param  list<string|null>  $row
     * @param  array{pincode: int, lat: int, lng: int, city: int, state: int}  $columns
     * @return array{pincode: string, lat: float, lng: float, city: string, state: string}|null
     */
    private function parse(array $row, array $columns): ?array
    {
        $pincode = Pincode::normalise((string) ($row[$columns['pincode']] ?? ''));

        // A bad pincode is skipped, not guessed at: it is the primary key, and
        // one wrong row would shadow a real centroid.
        if (! Pincode::isValid($pincode)) {
            return null;
        }

        $lat = (string) ($row[$columns['lat']] ?? '');
        $lng = (string) ($row[$columns['lng']] ?? '');

        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        $city = trim((string) ($row[$columns['city']] ?? ''));
        $state = trim((string) ($row[$columns['state']] ?? ''));

        if ($city === '' || $state === '') {
            return null;
        }

        return [
            'pincode' => $pincode,
            'lat' => (float) $lat,
            'lng' => (float) $lng,
            'city' => mb_substr($city, 0, 80),
            'state' => mb_substr($state, 0, 80),
        ];
    }

    /**
     * @param  list<array{pincode: string, lat: float, lng: float, city: string, state: string}>  $batch
     */
    private function flush(array $batch): int
    {
        if ($batch === []) {
            return 0;
        }

        PincodeCentroid::query()->upsert($batch, ['pincode'], ['lat', 'lng', 'city', 'state']);

        return count($batch);
    }
}
