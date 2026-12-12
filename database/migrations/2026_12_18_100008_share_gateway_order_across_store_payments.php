<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Part of approved change 1 (requirement 7.3): the store orders of one
 * checkout each keep a payment row, and those rows share the one gateway
 * order. The unique key on gateway_order_id becomes a plain index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique('payments_gateway_order_unique');
            $table->index('gateway_order_id', 'payments_gateway_order_index');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payments_gateway_order_index');
            $table->unique('gateway_order_id', 'payments_gateway_order_unique');
        });
    }
};
