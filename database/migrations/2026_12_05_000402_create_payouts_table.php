<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One settlement to one store for one period.
 *
 * period_start / period_end are `date` columns holding IST calendar days, not
 * instants: a settlement is "01-12-2026 to 31-12-2026" as a human reads it.
 * The UTC window those days map to is built by SettlementPeriod, because
 * midnight in Kolkata is 18:30 UTC the day before.
 *
 * The three money columns are sums of the attached lines, stored so a screen
 * never re-adds them and so a later order edit cannot restate a paid
 * settlement. unsigned because a store is never owed a negative amount: v1 has
 * no clawback, and a refunded order never reaches a line in the first place.
 *
 * paid_at / paid_by instead of the status_changed_* trio the other tables
 * carry: a settlement has one move, so there is only one thing to stamp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('seller_id')->constrained()->restrictOnDelete();

            $table->string('status', 10)->default('pending');

            $table->date('period_start');
            $table->date('period_end');

            $table->unsignedInteger('orders_count');
            $table->unsignedInteger('gross_paise');
            $table->unsignedInteger('commission_paise');
            $table->unsignedInteger('net_paise');

            // The bank's UTR, written when an admin marks the transfer done.
            $table->string('reference', 64)->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // One settlement per store per window. A second run over the same
            // dates is a mistake, not a top-up.
            $table->unique(['seller_id', 'period_start', 'period_end'], 'payouts_store_period_unique');
            $table->index(['status', 'period_end'], 'payouts_pending_run_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
