<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A stay at a lodge, the rooms it holds (one or more, all of one type), and
 * the stays of guests who came without a booking.
 *
 * check_in / check_out are IST calendar days. The night of check_out is not
 * part of the stay: it is not charged and the room is free again that day.
 *
 * The type's name, the price per night, the lodge's check-in and check-out
 * times and its cancel window are copied when booked, so a later change never
 * alters a booking the customer already paid for. A room type with a booking
 * cannot be deleted (DeleteRoomTypeAction), and the foreign key says so too;
 * a room taken away later leaves its name. Commission and the lodge's share
 * are snapshotted as for a table booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lodging_bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->foreignId('lodging_room_type_id')->constrained()->restrictOnDelete();
            $table->string('room_type_name', 60);
            $table->date('check_in');
            $table->date('check_out');
            $table->time('check_in_time');
            $table->time('check_out_time');
            $table->unsignedSmallInteger('cancel_window_hours');
            $table->unsignedSmallInteger('guests');
            $table->unsignedBigInteger('price_per_night_paise');
            $table->unsignedBigInteger('total_paise');
            $table->unsignedBigInteger('commission_paise');
            $table->unsignedBigInteger('seller_payout_paise');
            $table->string('contact_name', 80);
            $table->string('contact_phone', 15);
            $table->string('status', 16)->default('pending_payment');
            $table->string('status_reason', 500)->nullable();
            $table->string('cancelled_by', 16)->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'check_in', 'check_out'], 'lodging_bookings_hold_index');
            $table->index(['seller_id', 'status', 'check_in'], 'lodging_bookings_queue_index');
            $table->index(['customer_id', 'check_in'], 'lodging_bookings_customer_index');
        });

        Schema::create('lodging_booking_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lodging_booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lodging_room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('room_name', 40);
            $table->timestamps();

            $table->unique(['lodging_booking_id', 'lodging_room_id'], 'lodging_booking_rooms_unique');
        });

        Schema::create('lodging_walk_ins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lodging_room_id')->constrained()->cascadeOnDelete();
            $table->date('check_in');
            $table->date('check_out');
            $table->timestamps();

            $table->index(['lodging_room_id', 'check_in', 'check_out'], 'lodging_walk_ins_hold_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lodging_walk_ins');
        Schema::dropIfExists('lodging_booking_rooms');
        Schema::dropIfExists('lodging_bookings');
    }
};
