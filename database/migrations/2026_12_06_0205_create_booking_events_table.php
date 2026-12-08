<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The "Booking activity" list on the tracking screen: one row per thing that
 * happened, appended by the booking actions and never edited. Append-only, so
 * no updated_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);
            $table->string('actor', 16);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['booking_id', 'id'], 'booking_events_timeline_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_events');
    }
};
