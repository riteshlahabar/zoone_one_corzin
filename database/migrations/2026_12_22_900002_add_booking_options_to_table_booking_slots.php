<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a customer may book in each table slot, ticked by the restaurant:
 * "Table only" (the table's charge is paid) and "Table + order food now"
 * (no charge, the food is paid online). At least one stays ticked.
 *
 * Add-only, both defaulting to on, so every slot that exists offers both
 * options exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_booking_slots', function (Blueprint $table): void {
            $table->boolean('allows_table_only')->default(true)->after('tables');
            $table->boolean('allows_food_now')->default(true)->after('allows_table_only');
        });
    }

    public function down(): void
    {
        Schema::table('table_booking_slots', function (Blueprint $table): void {
            $table->dropColumn(['allows_table_only', 'allows_food_now']);
        });
    }
};
