<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the store charges to deliver. Checkout has to put a number in
 * orders.delivery_fee_paise, and a hardcoded one would be a platform rule the
 * store cannot see or change.
 *
 * One flat per-order fee, not a distance table: v1 has no fleet and no rider
 * cost to model. Zero — the default — means the store delivers free.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->unsignedInteger('delivery_fee_paise')->default(0)->after('min_order_paise');
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropColumn('delivery_fee_paise');
        });
    }
};
