<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a coupon lives on its way to an order.
 *
 * carts.coupon_id — the code the customer applied to this basket; checked
 * again at checkout and inside PlaceOrderAction.
 * orders.coupon_code / discount_paise — the snapshot. items_total_paise stays
 * the gross of the lines; grand = items − discount + fee.
 * order_lines.discount_paise — the line's share of the discount. Commission,
 * taxable value and GST are computed on line_total − discount_paise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carts', function (Blueprint $table): void {
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('coupon_code', 20)->nullable();
            $table->unsignedInteger('discount_paise')->default(0);
        });

        Schema::table('order_lines', function (Blueprint $table): void {
            $table->unsignedInteger('discount_paise')->default(0);
        });

        // Bookings are paid after service, so the discount is recorded on the
        // amount due: total_paise = price + visit fee − discount_paise.
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('coupon_code', 20)->nullable();
            $table->unsignedInteger('discount_paise')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('coupon_id');
            $t->dropColumn(['coupon_code', 'discount_paise']);
        });
        Schema::table('order_lines', fn (Blueprint $t) => $t->dropColumn('discount_paise'));
        Schema::table('orders', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('coupon_id');
            $t->dropColumn(['coupon_code', 'discount_paise']);
        });
        Schema::table('carts', fn (Blueprint $t) => $t->dropConstrainedForeignId('coupon_id'));
    }
};
