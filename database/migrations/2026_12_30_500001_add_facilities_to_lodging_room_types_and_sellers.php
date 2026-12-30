<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The facilities of a room type, and those a whole lodge has in common: two lists of {name, icon}, none = null. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lodging_room_types', function (Blueprint $table): void {
            $table->json('facilities')->nullable()->after('photos');
        });

        Schema::table('sellers', function (Blueprint $table): void {
            $table->json('facilities')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropColumn('facilities');
        });

        Schema::table('lodging_room_types', function (Blueprint $table): void {
            $table->dropColumn('facilities');
        });
    }
};
