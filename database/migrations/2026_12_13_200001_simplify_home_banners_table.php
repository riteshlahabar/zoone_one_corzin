<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Banners carry images, a link, an order and an on/off switch only
 * (rule 6, decisions 1–7, 12-12-2026):
 *  - adds an optional mobile image (phones fall back to the desktop image);
 *  - drops the title and the start/end schedule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_banners', function (Blueprint $table): void {
            $table->string('mobile_image_path', 255)->nullable()->after('image_path');
        });

        Schema::table('home_banners', function (Blueprint $table): void {
            $table->dropColumn(['title', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::table('home_banners', function (Blueprint $table): void {
            $table->string('title', 80)->nullable()->after('mobile_image_path');
            $table->dateTime('starts_at')->nullable()->after('is_active');
            $table->dateTime('ends_at')->nullable()->after('starts_at');
        });

        Schema::table('home_banners', function (Blueprint $table): void {
            $table->dropColumn('mobile_image_path');
        });
    }
};
