<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The store's wallet: one row per money event, credit or debit, in paise.
 * Balance = credits − debits. Rows are never edited or deleted; a mistake is
 * corrected by an adjustment row.
 *
 * The unique keys make every automatic posting idempotent: an order posts
 * each type once, a payout and a withdrawal once each. NULLs do not collide,
 * so adjustments (no source row) are unrestricted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->string('direction', 6);
            $table->unsignedBigInteger('amount_paise');
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('payout_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('withdrawal_request_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['order_id', 'type'], 'seller_ledger_order_type_unique');
            $table->index(['seller_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_ledger_entries');
    }
};
