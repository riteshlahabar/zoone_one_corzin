<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A pincode a seller enters has a city and a state but no map location until
 * the official list supplies one (owner, 16-12-2026), so lat/lng are optional.
 *
 * down() keeps every row: the old NOT NULL columns cannot hold "no location",
 * so those rows get 0,0, which up() reads back as "no location".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pincodes', function (Blueprint $table): void {
            $table->decimal('lat', 10, 7)->nullable()->change();
            $table->decimal('lng', 10, 7)->nullable()->change();
        });

        DB::table('pincodes')->where('lat', 0)->where('lng', 0)->update(['lat' => null, 'lng' => null]);
    }

    public function down(): void
    {
        DB::table('pincodes')
            ->where(fn ($query) => $query->whereNull('lat')->orWhereNull('lng'))
            ->update(['lat' => 0, 'lng' => 0]);

        Schema::table('pincodes', function (Blueprint $table): void {
            $table->decimal('lat', 10, 7)->nullable(false)->change();
            $table->decimal('lng', 10, 7)->nullable(false)->change();
        });
    }
};
