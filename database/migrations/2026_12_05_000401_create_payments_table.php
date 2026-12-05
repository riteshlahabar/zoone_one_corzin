<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One payment attempt against one order. Not unique on order_id: a customer
 * whose card is declined gets a second row, so the failure stays on the record
 * instead of being overwritten by the retry.
 *
 * The gateway's own ids are kept because they are the only way to reconcile
 * with a Razorpay statement, and because the webhook arrives knowing nothing
 * but gateway_order_id. The signature itself is not stored — it is checked on
 * arrival and has no second use.
 *
 * No refunded_paise column: v1 refunds the whole order or nothing, so the
 * amount sent back is always amount_paise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('order_id')->constrained()->restrictOnDelete();

            $table->string('status', 10)->default('created');

            // Which driver took the money. An order paid before a gateway
            // switch must still be refundable through the one that holds it.
            $table->string('gateway', 20);

            $table->string('gateway_order_id', 64)->nullable();
            $table->string('gateway_payment_id', 64)->nullable();
            $table->string('gateway_refund_id', 64)->nullable();

            $table->unsignedInteger('amount_paise');

            $table->text('failure_reason')->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();

            $table->timestamps();

            // The webhook's lookup: it has the gateway's order id and nothing
            // else, so this has to be unique or it cannot identify a payment.
            $table->unique('gateway_order_id', 'payments_gateway_order_unique');
            $table->index('gateway_payment_id', 'payments_gateway_payment_index');
            $table->index(['order_id', 'status'], 'payments_order_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
