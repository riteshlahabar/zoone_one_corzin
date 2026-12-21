<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin → Nearby Places: hospitals, ATMs, restaurants… the admin adds for the
 * storefront's /places.
 *
 *   category_id         a marketplace category; subcategory_id one of its own.
 *                       Neither can be deleted while a place uses it
 *   price_range         App\Places\PriceRange values
 *   image_path          public disk, places/<random>.<ext>; null only on an
 *                       imported place, which stays inactive until it has one
 *   place_weekly_hours  ISO weekday (1 = Monday), IST wall clock; no rows =
 *                       hours not known; times are null on a closed day
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('places', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('short_description', 255)->nullable();
            $table->text('about')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('price_range', 10)->nullable();
            $table->json('facilities')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('whatsapp', 15)->nullable();
            $table->string('address_line', 255);
            $table->string('area', 120);
            $table->string('city', 120);
            $table->string('landmark', 120)->nullable();
            $table->string('district', 120);
            $table->string('state', 60);
            $table->char('pincode', 6);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'pincode']);
            $table->index(['is_active', 'lat', 'lng']);
        });

        Schema::create('place_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('place_id')->constrained()->cascadeOnDelete();
            $table->string('path', 255);
            $table->timestamps();
        });

        Schema::create('place_weekly_hours', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('place_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->unique(['place_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('place_weekly_hours');
        Schema::dropIfExists('place_photos');
        Schema::dropIfExists('places');
    }
};
