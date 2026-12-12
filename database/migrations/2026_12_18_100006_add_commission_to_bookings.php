<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consolidated requirements 8 (approved change 7): a booking snapshots its
 * commission when placed; the store's wallet and settlement pick it up once
 * the booking is completed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('commission_slab_id')->nullable()->after('discount')->constrained()->nullOnDelete();
            $table->unsignedInteger('commission_rate_bps')->default(0)->after('commission_slab_id');
            $table->decimal('commission', 12, 2)->default(0)->after('commission_rate_bps');
            $table->decimal('seller_payout', 12, 2)->default(0)->after('commission');
        });

        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->foreignId('booking_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
            $table->unique(['booking_id', 'type'], 'seller_ledger_booking_type_unique');
        });

        Schema::table('payout_lines', function (Blueprint $table): void {
            $table->unsignedBigInteger('order_id')->nullable()->change();
            $table->foreignId('booking_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payout_lines', function (Blueprint $table): void {
            $table->dropForeign(['booking_id']);
        });
        Schema::table('payout_lines', function (Blueprint $table): void {
            $table->dropColumn('booking_id');
        });

        // The foreign key goes first: MySQL keeps the unique index for it.
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->dropForeign(['booking_id']);
        });
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->dropUnique('seller_ledger_booking_type_unique');
            $table->dropColumn('booking_id');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['commission_slab_id']);
            $table->dropColumn(['commission_slab_id', 'commission_rate_bps', 'commission', 'seller_payout']);
        });
    }
};
