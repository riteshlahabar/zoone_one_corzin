<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A lodge's coupon on a stay, as for a service booking.
 *
 * lodging_bookings: the coupon's code and discount are copied when booked.
 * total_paise = rooms × nights × price − discount_paise, what the customer
 * pays; a booking from before has no discount, so its total stays right.
 * coupon_redemptions: exactly one of order_id, booking_id and
 * lodging_booking_id is set, each unique, so a stay redeems once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lodging_bookings', function (Blueprint $table): void {
            $table->foreignId('coupon_id')->nullable()->after('price_per_night_paise')->constrained()->nullOnDelete();
            $table->string('coupon_code', 20)->nullable()->after('coupon_id');
            $table->unsignedBigInteger('discount_paise')->default(0)->after('coupon_code');
        });

        Schema::table('coupon_redemptions', function (Blueprint $table): void {
            $table->foreignId('lodging_booking_id')->nullable()->after('booking_id')->unique()->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Without its link a stay's use would belong to nothing.
        DB::table('coupon_redemptions')->whereNotNull('lodging_booking_id')->delete();

        // The foreign key goes first: MySQL keeps the unique index for it.
        Schema::table('coupon_redemptions', function (Blueprint $table): void {
            $table->dropForeign(['lodging_booking_id']);
        });
        Schema::table('coupon_redemptions', function (Blueprint $table): void {
            $table->dropUnique(['lodging_booking_id']);
            $table->dropColumn('lodging_booking_id');
        });

        Schema::table('lodging_bookings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn(['coupon_code', 'discount_paise']);
        });
    }
};
