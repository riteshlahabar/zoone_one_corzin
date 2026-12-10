<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Holds an online order's earning until its return window closes.
 *
 *   hold_status  null = never held · on_hold · released · reversed
 *   release_at   delivered_at + the window (UTC), fixed at delivery
 *   hold_days    the window in force at delivery, so a later config change
 *                does not move a hold already placed
 *
 * hold_status is the one column a ledger row may change after it is written,
 * and only forward (on_hold → released | reversed). Amounts never change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->string('hold_status', 10)->nullable()->after('amount_paise');
            $table->timestamp('release_at')->nullable()->after('hold_status');
            $table->unsignedSmallInteger('hold_days')->nullable()->after('release_at');

            $table->index(['hold_status', 'release_at'], 'seller_ledger_hold_release_index');
        });
    }

    public function down(): void
    {
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->dropIndex('seller_ledger_hold_release_index');
            $table->dropColumn(['hold_status', 'release_at', 'hold_days']);
        });
    }
};
