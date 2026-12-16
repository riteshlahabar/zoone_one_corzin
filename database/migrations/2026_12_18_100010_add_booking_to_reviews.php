<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Owner, 16-12-2026: a customer can review a service after the booking is
 * completed. Unique, so a booking takes one review; RESTRICT, like the other
 * parents of a review. order_id and item_id were nullable from the start.
 *
 * down() removes only the link: the reviews stay, still filed against their
 * service and store.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->foreignId('booking_id')->nullable()->after('order_id')->constrained()->restrictOnDelete();
            $table->unique('booking_id', 'reviews_booking_unique');
        });
    }

    public function down(): void
    {
        // The key goes first: MySQL will not drop an index a foreign key uses.
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropForeign(['booking_id']);
        });
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropUnique('reviews_booking_unique');
            $table->dropColumn('booking_id');
        });
    }
};
