<?php

declare(strict_types=1);

namespace App\Actions\Pincode;

use App\Models\PincodeCentroid;
use App\Support\PincodeDirectory;

/**
 * Writes the official list over the pincode table: new pincodes are added,
 * existing ones (a seller's included) take the official city and state, and
 * the official location when the list has one. Nothing is deleted, so it can
 * be run again at any time.
 */
final class LoadOfficialPincodesAction
{
    /** Rows per upsert. Shared hosting, so memory matters more than speed. */
    private const CHUNK = 500;

    /** @return int pincodes written */
    public function handle(PincodeDirectory $directory): int
    {
        $written = 0;
        $located = [];
        $unlocated = [];

        foreach ($directory->rows() as $row) {
            $row['lat'] === null ? $unlocated[] = $row : $located[] = $row;

            if (count($located) >= self::CHUNK) {
                $written += $this->write($located, ['lat', 'lng', 'city', 'state']);
                $located = [];
            }

            if (count($unlocated) >= self::CHUNK) {
                $written += $this->write($unlocated, ['city', 'state']);
                $unlocated = [];
            }
        }

        // A list without a point never removes one we already have.
        return $written
            + $this->write($located, ['lat', 'lng', 'city', 'state'])
            + $this->write($unlocated, ['city', 'state']);
    }

    /**
     * @param  list<array{pincode: string, lat: ?float, lng: ?float, city: string, state: string}>  $rows
     * @param  list<string>  $update
     */
    private function write(array $rows, array $update): int
    {
        if ($rows !== []) {
            PincodeCentroid::query()->upsert($rows, ['pincode'], $update);
        }

        return count($rows);
    }
}
