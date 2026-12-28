<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row: the storefront home page's title, description and keywords for
 * Google. Read through SeoSettingRepository, which caches it. No row means
 * the home page keeps its default title and prints no description or keywords.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 255);
            $table->string('description', 1000);
            $table->string('keywords', 1000)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_settings');
    }
};
