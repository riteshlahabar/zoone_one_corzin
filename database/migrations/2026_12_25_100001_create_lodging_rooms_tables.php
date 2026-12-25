<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a lodge lets and on what terms: one settings row (no row = it takes no
 * bookings yet), its room types (Standard AC Room) and the rooms of each, by
 * the name the seller gave (101, Garden room), unique in the lodge.
 *
 * Times are IST wall clock. Integer paise. `photos` is the list of stored
 * paths, cover first. An inactive type, or a room that is not open, takes no
 * new booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lodging_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->unique()->constrained()->cascadeOnDelete();
            $table->time('check_in_time');
            $table->time('check_out_time');
            $table->unsignedSmallInteger('cancel_window_hours');
            $table->timestamps();
        });

        Schema::create('lodging_room_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->unsignedBigInteger('price_per_night_paise');
            $table->unsignedTinyInteger('max_guests');
            $table->json('photos')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['seller_id', 'name'], 'lodging_room_types_name_unique');
        });

        Schema::create('lodging_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lodging_room_type_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->boolean('is_open')->default(true);
            $table->timestamps();

            $table->unique(['seller_id', 'name'], 'lodging_rooms_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lodging_rooms');
        Schema::dropIfExists('lodging_room_types');
        Schema::dropIfExists('lodging_settings');
    }
};
