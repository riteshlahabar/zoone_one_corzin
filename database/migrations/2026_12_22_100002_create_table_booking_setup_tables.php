<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a restaurant takes table bookings: one settings row (no row = switched
 * off), its time slots and the dates it takes none.
 *
 * A slot works like a service slot (provider_slots): `tables` tables may be
 * booked at `starts_at` (IST wall clock), each held for `duration_minutes`,
 * either on one `slot_date` or, without one, every `weekday` (ISO, 1 = Monday)
 * from `starts_on` to `ends_on` (both included, null = open). A dated row
 * with `replaces_slot_id` stands in for that repeating slot on its date; with
 * `is_removed` it only hides it there. Duplicates are refused by the slot
 * actions under a lock on the seller row, as for services.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_booking_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('table_booking_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->date('slot_date')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->time('starts_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('tables');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_removed')->default(false);
            $table->foreignId('replaces_slot_id')->nullable()->constrained('table_booking_slots')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['seller_id', 'slot_date'], 'table_slots_date_index');
            $table->index(['seller_id', 'weekday'], 'table_slots_weekday_index');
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
        Schema::dropIfExists('table_booking_slots');
        Schema::dropIfExists('table_booking_settings');
    }
};
