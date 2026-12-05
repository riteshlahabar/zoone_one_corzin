<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\PincodeCentroid;
use Illuminate\Database\Seeder;

/**
 * Enough pincodes to develop and test against — NOT the real dataset.
 *
 * India has about 19,000 pincodes and they do not belong in a PHP file.
 * `php artisan pincodes:import <csv>` loads a real one. These rows exist so
 * the storefront's location filter can be driven locally and in tests, and
 * they cover Pune and Pimpri-Chinchwad because that is the area the client
 * design shows in its header.
 *
 * **The coordinates are approximate centroids**, good to roughly a kilometre.
 * That is the accuracy the whole feature claims — pincode-level, never
 * street-level — so they are honest for development, and the import command
 * replaces them with whatever the real dataset says.
 */
class PincodeSeeder extends Seeder
{
    /** @var list<array{pincode: string, lat: float, lng: float, city: string, state: string}> */
    private const PINCODES = [
        ['pincode' => '411001', 'lat' => 18.5204, 'lng' => 73.8567, 'city' => 'Pune', 'state' => 'Maharashtra'],
        ['pincode' => '411004', 'lat' => 18.5100, 'lng' => 73.8300, 'city' => 'Pune', 'state' => 'Maharashtra'],
        ['pincode' => '411014', 'lat' => 18.5600, 'lng' => 73.9400, 'city' => 'Pune', 'state' => 'Maharashtra'],
        ['pincode' => '411017', 'lat' => 18.6300, 'lng' => 73.8000, 'city' => 'Pimpri-Chinchwad', 'state' => 'Maharashtra'],
        ['pincode' => '411018', 'lat' => 18.6200, 'lng' => 73.8100, 'city' => 'Pimpri-Chinchwad', 'state' => 'Maharashtra'],
        ['pincode' => '411019', 'lat' => 18.6500, 'lng' => 73.7700, 'city' => 'Pimpri-Chinchwad', 'state' => 'Maharashtra'],
        ['pincode' => '411033', 'lat' => 18.6400, 'lng' => 73.7500, 'city' => 'Pimpri-Chinchwad', 'state' => 'Maharashtra'],
        ['pincode' => '411057', 'lat' => 18.5900, 'lng' => 73.7400, 'city' => 'Pune', 'state' => 'Maharashtra'],
        ['pincode' => '412105', 'lat' => 18.7500, 'lng' => 73.8700, 'city' => 'Pune', 'state' => 'Maharashtra'],
        ['pincode' => '400001', 'lat' => 18.9388, 'lng' => 72.8354, 'city' => 'Mumbai', 'state' => 'Maharashtra'],
        ['pincode' => '110001', 'lat' => 28.6330, 'lng' => 77.2190, 'city' => 'New Delhi', 'state' => 'Delhi'],
    ];

    public function run(): void
    {
        foreach (self::PINCODES as $row) {
            // Idempotent: re-seeding corrects a centroid instead of failing on
            // the primary key.
            PincodeCentroid::query()->updateOrCreate(
                ['pincode' => $row['pincode']],
                $row,
            );
        }
    }
}
