<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin → Page Banners: the top banner image of each storefront landing page.
 *
 *   page                          PageBannerPage value, one row per page at most
 *   image_path/mobile_image_path  public disk, banners/<random>.<ext>
 *
 * A page with no row, no desktop image or is_active off keeps its own colours.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_banners', function (Blueprint $table): void {
            $table->id();
            $table->string('page', 30)->unique();
            $table->string('image_path', 255)->nullable();
            $table->string('mobile_image_path', 255)->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_banners');
    }
};
