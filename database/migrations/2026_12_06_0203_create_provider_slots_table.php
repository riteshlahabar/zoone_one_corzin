<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A provider's weekly slot template: on this weekday a job may start at this
 * wall-clock time, and this many jobs may run at once. Times are IST wall
 * clock, like sellers.opens_at; a booking's starts_at is stored UTC.
 *
 * weekday is ISO-8601: 1 Monday … 7 Sunday.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->timestamps();

            $table->unique(['seller_id', 'weekday', 'starts_at'], 'provider_slots_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_slots');
    }
};
