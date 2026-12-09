<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How many of an item the store has left. Placing an order takes from it; a
 * rejection or cancellation puts it back; at 0 the item stops selling.
 *
 * Nullable on purpose: null means "not counted". Services and their package
 * tiers are not counted, and rows that existed before this column keep
 * selling exactly as they did until the seller enters a number — the seller
 * form requires one for a product from now on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->unsignedInteger('stock_qty')->nullable()->after('is_in_stock');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn('stock_qty');
        });
    }
};
