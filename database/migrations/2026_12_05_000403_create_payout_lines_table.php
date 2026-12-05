<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One delivered order inside one settlement.
 *
 * order_id is unique across the whole table, not just within a payout: an
 * order may be settled once, ever. That constraint is the guard against paying
 * a store twice, and it is in the schema rather than only in the action
 * because a second settlement run must fail at the database if it ever gets
 * past the query.
 *
 * The three amounts are copied from the order's own snapshot columns. Copied
 * rather than joined so a paid statement reads the same next year.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payout_lines', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('payout_id')->constrained()->cascadeOnDelete();

            // Unique, and restricted: an order inside a paid settlement is not
            // a row anything may delete.
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();

            $table->unsignedInteger('gross_paise');
            $table->unsignedInteger('commission_paise');
            $table->unsignedInteger('net_paise');

            $table->timestamps();

            $table->index('payout_id', 'payout_lines_payout_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_lines');
    }
};
