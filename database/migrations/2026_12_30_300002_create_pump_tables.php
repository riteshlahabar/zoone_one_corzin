<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a petrol pump offers: the price of each fuel, its EV chargers and its
 * facilities. A row belongs to a seller's pump (seller_id) or to one the admin
 * added in Nearby Places (place_id), never to both; one row per fuel and per
 * facility of a pump. `priced_at` is IST wall clock.
 *
 * pump_photos are a seller's further photos; a place has place_photos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pump_fuels', function (Blueprint $table): void {
            $this->owner($table);
            $table->string('fuel', 20);
            $table->decimal('price', 8, 2);
            $table->boolean('is_available')->default(true);
            $table->dateTime('priced_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['seller_id', 'fuel']);
            $table->unique(['place_id', 'fuel']);
        });

        Schema::create('pump_chargers', function (Blueprint $table): void {
            $this->owner($table);
            $table->string('type', 10);
            $table->decimal('power_kw', 5, 1);
            $table->string('connector', 40);
            $table->string('typical_use', 80)->nullable();
            $table->boolean('is_available')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pump_facilities', function (Blueprint $table): void {
            $this->owner($table);
            $table->string('facility', 30);
            $table->string('status', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['seller_id', 'facility']);
            $table->unique(['place_id', 'facility']);
        });

        Schema::create('pump_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('path', 255);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pump_photos');
        Schema::dropIfExists('pump_facilities');
        Schema::dropIfExists('pump_chargers');
        Schema::dropIfExists('pump_fuels');
    }

    private function owner(Blueprint $table): void
    {
        $table->id();
        $table->foreignId('seller_id')->nullable()->constrained()->cascadeOnDelete();
        $table->foreignId('place_id')->nullable()->constrained()->cascadeOnDelete();
    }
};
