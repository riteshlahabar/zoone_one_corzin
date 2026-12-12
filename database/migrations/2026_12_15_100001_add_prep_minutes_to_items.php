<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Decision #51: a food item's preparation time, in minutes. The one new
 * column food needs; blank falls back to the store's own preparation time.
 * Products and services leave it empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->unsignedSmallInteger('prep_minutes')->nullable()->after('food_type');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn('prep_minutes');
        });
    }
};
