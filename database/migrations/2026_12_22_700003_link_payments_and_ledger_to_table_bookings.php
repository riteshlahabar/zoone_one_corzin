<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A table booking's online payment and the restaurant's wallet credit for it.
 * Money history, so like a service booking's they block deleting the booking.
 * One wallet row per booking and type, as for bookings and orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('table_booking_id')->nullable()->after('booking_id')->constrained()->restrictOnDelete();
        });

        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->foreignId('table_booking_id')->nullable()->after('booking_id')->constrained()->restrictOnDelete();
            $table->unique(['table_booking_id', 'type'], 'seller_ledger_table_booking_type_unique');
        });
    }

    public function down(): void
    {
        // The foreign key goes first: MySQL keeps the unique index for it.
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->dropForeign(['table_booking_id']);
        });
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->dropUnique('seller_ledger_table_booking_type_unique');
            $table->dropColumn('table_booking_id');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['table_booking_id']);
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('table_booking_id');
        });
    }
};
