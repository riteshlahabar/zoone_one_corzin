<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The store address becomes structured, and a store may sell to all India.
 *
 * `address_line` is kept as "Address line 1" rather than renamed: every row
 * already holds a street address there, so no data moves and no reader of the
 * column breaks. Line 2 and landmark are new and optional.
 *
 * `covers_all_india` is a flag on the store, not a coverage row: it matches
 * every pincode, so it needs no join. The pincode index serves the "own shop
 * pincode is always covered" half of the coverage lookup.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->string('address_line_2', 255)->nullable()->after('address_line');
            $table->string('landmark', 150)->nullable()->after('address_line_2');
            $table->boolean('covers_all_india')->default(false)->after('zone_radius_km');

            $table->index('pincode');
            $table->index('covers_all_india');
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropIndex(['pincode']);
            $table->dropIndex(['covers_all_india']);
            $table->dropColumn(['address_line_2', 'landmark', 'covers_all_india']);
        });
    }
};
