<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Item extra fields: HSN/SAC, purchase (cost) price, a per-order quantity cap,
 * food type and search tags. The HSN code is snapshotted onto order_lines at
 * placement, like the GST rate. Food type is only offered for a
 * super-category whose admin switched uses_food_type on — never by slug.
 *
 * Every new column is nullable or defaulted, so existing rows sell exactly as
 * they did: no cap, no cost, food type "not applicable", no tags.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->string('hsn_code', 8)->nullable()->after('gst_rate_id');
            $table->unsignedInteger('purchase_price_paise')->nullable()->after('price_paise');
            $table->unsignedSmallInteger('max_per_order')->nullable()->after('stock_qty');
            $table->string('food_type', 10)->default('na')->after('kind');
            $table->string('tags', 500)->nullable()->after('description');
        });

        Schema::table('order_lines', function (Blueprint $table): void {
            $table->string('hsn_code', 8)->nullable()->after('sku');
        });

        Schema::table('super_categories', function (Blueprint $table): void {
            $table->boolean('uses_food_type')->default(false)->after('allows_subscription');
        });
    }

    public function down(): void
    {
        Schema::table('super_categories', function (Blueprint $table): void {
            $table->dropColumn('uses_food_type');
        });

        Schema::table('order_lines', function (Blueprint $table): void {
            $table->dropColumn('hsn_code');
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn(['hsn_code', 'purchase_price_paise', 'max_per_order', 'food_type', 'tags']);
        });
    }
};
