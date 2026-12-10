<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin → Home banners: the images in the storefront hero.
 *
 *   image_path         public disk, banners/<random>.<ext>
 *   link_type          HomeBannerLinkType value: none, store, category, offer, url
 *   link_target_id     seller / category / coupon id for those link types
 *   link_url           http(s) URL or a site path, for link_type url
 *   starts_at/ends_at  optional IST wall-clock window (null = open)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_banners', function (Blueprint $table): void {
            $table->id();
            $table->string('image_path', 255);
            $table->string('title', 80)->nullable();
            $table->string('link_type', 10)->default('none');
            $table->unsignedBigInteger('link_target_id')->nullable();
            $table->string('link_url', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_banners');
    }
};
