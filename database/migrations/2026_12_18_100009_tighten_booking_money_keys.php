<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Final audit fixes to changes 1, 4 and 7:
 *
 * - A booking's payment, wallet and settlement rows are money history: like an
 *   order's, they now block deleting the booking (RESTRICT) instead of being
 *   deleted with it or losing the link.
 * - A recurring charge renews a subscription once: unique gateway payment id.
 *   The Razorpay subscription id is indexed for the webhook lookup.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['payments', 'seller_ledger_entries', 'payout_lines'] as $table) {
            Schema::table($table, function (Blueprint $t): void {
                $t->dropForeign(['booking_id']);
            });
            Schema::table($table, function (Blueprint $t): void {
                $t->foreign('booking_id')->references('id')->on('bookings')->restrictOnDelete();
            });
        }

        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->unique('gateway_payment_id', 'seller_subscriptions_gateway_payment_unique');
            $table->index('gateway_subscription_id', 'seller_subscriptions_gateway_subscription_index');
        });
    }

    public function down(): void
    {
        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->dropUnique('seller_subscriptions_gateway_payment_unique');
            $table->dropIndex('seller_subscriptions_gateway_subscription_index');
        });

        $rules = ['payments' => 'cascade', 'seller_ledger_entries' => 'set null', 'payout_lines' => 'set null'];

        foreach ($rules as $table => $rule) {
            Schema::table($table, function (Blueprint $t): void {
                $t->dropForeign(['booking_id']);
            });
            Schema::table($table, function (Blueprint $t) use ($rule): void {
                $t->foreign('booking_id')->references('id')->on('bookings')->onDelete($rule);
            });
        }
    }
};
