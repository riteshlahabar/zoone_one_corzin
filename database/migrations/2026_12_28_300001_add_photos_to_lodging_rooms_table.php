<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A room's own photos: the list of stored paths, cover first. None = its room type's photos are shown. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lodging_rooms', function (Blueprint $table): void {
            $table->json('photos')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('lodging_rooms', function (Blueprint $table): void {
            $table->dropColumn('photos');
        });
    }
};
