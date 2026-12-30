<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One place on a service slot of today, taken by a customer who came without
 * a booking. Nobody is recorded, so it is not a `bookings` row, which needs a
 * customer and a service.
 *
 * starts_at / ends_at are the slot's times when the button was pressed, IST
 * wall clock like bookings, and no slot id: a repeating slot changed for one
 * date gets another row, and the walk-in holds its time whatever happens to
 * the slot later. A slot with three walk-ins has three rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_walk_ins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();

            $table->index(['seller_id', 'starts_at', 'ends_at'], 'service_walk_ins_hold_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_walk_ins');
    }
};
