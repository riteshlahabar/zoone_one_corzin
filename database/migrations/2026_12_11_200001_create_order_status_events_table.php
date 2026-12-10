<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per order status change, written by ChangesOrderStatus::write() in
 * the same transaction as the status itself. Append-only: no updated_at.
 *
 *   from_status  the status the order left
 *   actor        OrderActor value: customer, seller, admin, system
 *   reason       the reason the move carried (reject, cancel, admin moves)
 *
 * Nothing is backfilled: older orders fall back to placed_at / delivered_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('actor', 10);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_events');
    }
};
