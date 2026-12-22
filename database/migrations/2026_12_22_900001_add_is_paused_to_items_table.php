<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The seller's own Pause on a product or dish: hidden from customers for a
 * while, not deleted. Its own column, apart from the seller's stock flag
 * (is_in_stock) and ZooneOne's deactivation (is_stock_blocked).
 *
 * Add-only, defaulting to not paused, so every listing sells exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->boolean('is_paused')->default(false)->after('is_stock_blocked');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn('is_paused');
        });
    }
};
