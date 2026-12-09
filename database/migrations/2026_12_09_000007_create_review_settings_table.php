<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row: how the home page picks its top-rated stores. The average is
 * kept in tenths of a star (40 = 4.0) so no float column is needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('home_min_average_tenths')->default(40);
            $table->unsignedSmallInteger('home_min_reviews')->default(3);
            $table->unsignedTinyInteger('home_store_limit')->default(4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_settings');
    }
};
