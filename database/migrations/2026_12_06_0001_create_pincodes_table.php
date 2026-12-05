<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pincode centroids — the customer's half of serviceability.
 *
 * `sellers` has carried lat/lng since day one, but the customer side had
 * nothing to measure from: `addresses.lat`/`lng` are never filled, because
 * the design has no map pin. So every listing showed every approved store
 * regardless of where the customer was, and checkout was the first place
 * anyone learned a store could not reach them.
 *
 * A centroid per pincode is the accuracy the data can honestly support:
 * pincode-level, not street-level. Decided with the user 05-12-2026 over a
 * map pin (needs a widget and a geocoding key) and browser geolocation
 * (needs a permission prompt and HTTPS, and refuses guests who decline).
 *
 * Not a seeder's job to fill: `php artisan pincodes:import <csv>` loads a real
 * dataset. The seeder carries only the handful of rows the tests and local
 * development need.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pincodes', function (Blueprint $table): void {
            // The pincode IS the key — there is no second identifier for one,
            // and every lookup in the app is by the six digits.
            $table->char('pincode', 6)->primary();

            // Same precision as sellers.lat/lng, so Haversine compares like
            // with like and no column silently rounds the other's input.
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);

            $table->string('city', 80);
            $table->string('state', 80);

            $table->timestamps();

            // The picker offers "Pimpri, Pune" by name, so city is searched.
            $table->index('city');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pincodes');
    }
};
