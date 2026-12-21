<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a restaurant takes table bookings: one settings row (no row = switched
 * off), any number of sessions per ISO weekday (1 = Monday) in IST wall-clock
 * time, and the dates it takes none. A session that closes at or before its
 * opening time runs past midnight.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_booking_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->boolean('auto_confirm')->default(false);
            $table->unsignedSmallInteger('hold_minutes')->default(90);
            $table->timestamps();
        });

        Schema::create('table_booking_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestamps();

            $table->unique(['seller_id', 'weekday', 'opens_at'], 'table_sessions_unique');
        });

        Schema::create('table_booking_closures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->date('closed_on');
            $table->string('note', 100)->nullable();
            $table->timestamps();

            $table->unique(['seller_id', 'closed_on'], 'table_closures_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_booking_closures');
        Schema::dropIfExists('table_booking_sessions');
        Schema::dropIfExists('table_booking_settings');
    }
};
