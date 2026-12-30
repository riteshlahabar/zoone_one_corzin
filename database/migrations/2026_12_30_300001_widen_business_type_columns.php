<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "petrol_pump" and "market_yard" are longer than the 10 characters the column had. */
return new class extends Migration
{
    private const TABLES = ['categories', 'commission_slabs'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('business_type', 20)->nullable()->change());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('business_type', 10)->nullable()->change());
        }
    }
};
