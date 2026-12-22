<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the restaurant charges to book a table "table only", typed by the
 * seller (a table for 2 = ₹100). Integer paise; 0 = free, so every table
 * that exists stays free.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dining_tables', function (Blueprint $table): void {
            $table->unsignedBigInteger('booking_charge_paise')->default(0)->after('area');
        });
    }

    public function down(): void
    {
        Schema::table('dining_tables', function (Blueprint $table): void {
            $table->dropColumn('booking_charge_paise');
        });
    }
};
