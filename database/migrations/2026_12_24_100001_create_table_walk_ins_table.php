<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A table taken by guests who came without a booking, ticked by the
 * restaurant for one time slot of today. No guest is recorded, so it is not a
 * `table_bookings` row, which needs a customer, a name and a phone.
 *
 * starts_at / ends_at are the slot's times when it was ticked, IST wall clock
 * like table_bookings, so the walk-in holds its time whatever happens to the
 * slot later. A table can be ticked once for a start time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_walk_ins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dining_table_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();

            $table->unique(['dining_table_id', 'starts_at'], 'table_walk_ins_table_unique');
            $table->index(['seller_id', 'starts_at', 'ends_at'], 'table_walk_ins_hold_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_walk_ins');
    }
};
