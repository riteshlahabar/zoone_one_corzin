<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a subscription was paid online: the gateway, the gateway's order id
 * (what Checkout and the webhook name) and its payment id. Null for a request
 * paid offline and confirmed by an admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->string('gateway', 20)->nullable()->after('payment_reference');
            $table->string('gateway_order_id', 64)->nullable()->unique()->after('gateway');
            $table->string('gateway_payment_id', 64)->nullable()->after('gateway_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->dropUnique(['gateway_order_id']);
            $table->dropColumn(['gateway', 'gateway_order_id', 'gateway_payment_id']);
        });
    }
};
