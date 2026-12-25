<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A lodging booking's online payment and the lodge's wallet credit for it, as
 * for table bookings: money history blocks deleting the booking, and there is
 * one wallet row per booking and type.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('lodging_booking_id')->nullable()->after('table_booking_id')->constrained()->restrictOnDelete();
        });

        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->foreignId('lodging_booking_id')->nullable()->after('table_booking_id')->constrained()->restrictOnDelete();
            $table->unique(['lodging_booking_id', 'type'], 'seller_ledger_lodging_booking_type_unique');
        });
    }

    public function down(): void
    {
        // The foreign key goes first: MySQL keeps the unique index for it.
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->dropForeign(['lodging_booking_id']);
        });
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->dropUnique('seller_ledger_lodging_booking_type_unique');
            $table->dropColumn('lodging_booking_id');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['lodging_booking_id']);
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('lodging_booking_id');
        });
    }
};
