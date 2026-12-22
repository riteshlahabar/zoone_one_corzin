<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A table booking is now paid online: "table only" pays the table's booking
 * charge, "table + food" pays the dishes ordered with it (no charge).
 * total_paise is what the customer pays, copied when booked, so a later price
 * change never changes a booking. Commission and the restaurant's share are
 * snapshotted like a service booking's and earned once the visit is over.
 *
 * Every existing booking was free: the defaults keep it so.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_bookings', function (Blueprint $table): void {
            $table->boolean('with_food')->default(false)->after('note');
            $table->unsignedBigInteger('total_paise')->default(0)->after('with_food');
            $table->unsignedBigInteger('commission_paise')->default(0)->after('total_paise');
            $table->unsignedBigInteger('seller_payout_paise')->default(0)->after('commission_paise');
        });

        Schema::create('table_booking_dishes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('table_booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 255);
            $table->unsignedBigInteger('unit_price_paise');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('line_total_paise');
            $table->boolean('from_cart')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_booking_dishes');

        Schema::table('table_bookings', function (Blueprint $table): void {
            $table->dropColumn(['with_food', 'total_paise', 'commission_paise', 'seller_payout_paise']);
        });
    }
};
