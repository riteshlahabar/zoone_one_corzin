<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Point 18 / decision #42: every money column moves from whole paise
 * (integers) to DECIMAL(12,2) rupees, renamed without the "_paise" suffix.
 * 49950 paise becomes 499.50. Values are copied with an exact division, so
 * history (orders, payouts, ledger, refunds, subscriptions) keeps its amounts.
 *
 * Take a database backup before running this on a live database.
 */
return new class extends Migration
{
    /** table => [old paise column => new rupee column, nullable] */
    private const COLUMNS = [
        'items' => [
            'price_paise' => ['selling_price', false],
            'compare_at_price_paise' => ['original_price', true],
            'purchase_price_paise' => ['purchase_price', true],
            'visit_fee_paise' => ['visit_fee', false],
        ],
        'bookings' => [
            'price_paise' => ['price', false],
            'visit_fee_paise' => ['visit_fee', false],
            'total_paise' => ['total', false],
            'discount_paise' => ['discount', false],
        ],
        'commission_slabs' => ['flat_fee_paise' => ['flat_fee', false]],
        'coupons' => [
            'max_discount_paise' => ['max_discount', true],
            'flat_off_paise' => ['flat_off', true],
            'min_order_paise' => ['min_order', false],
        ],
        'coupon_redemptions' => ['discount_paise' => ['discount', false]],
        'orders' => [
            'items_total_paise' => ['items_total', false],
            'delivery_fee_paise' => ['delivery_fee', false],
            'grand_total_paise' => ['grand_total', false],
            'commission_total_paise' => ['commission_total', false],
            'seller_payout_paise' => ['seller_payout', false],
            'gst_total_paise' => ['gst_total', false],
            'discount_paise' => ['discount', false],
        ],
        'order_lines' => [
            'unit_price_paise' => ['unit_price', false],
            'line_total_paise' => ['line_total', false],
            'commission_flat_fee_paise' => ['commission_flat_fee', false],
            'commission_paise' => ['commission', false],
            'taxable_paise' => ['taxable', false],
            'gst_paise' => ['gst', false],
            'discount_paise' => ['discount', false],
        ],
        'payments' => ['amount_paise' => ['amount', false]],
        'payouts' => [
            'gross_paise' => ['gross', false],
            'commission_paise' => ['commission', false],
            'net_paise' => ['net', false],
        ],
        'payout_lines' => [
            'gross_paise' => ['gross', false],
            'commission_paise' => ['commission', false],
            'net_paise' => ['net', false],
        ],
        'refund_requests' => ['approved_paise' => ['approved_amount', true]],
        'refund_request_lines' => ['amount_paise' => ['amount', false]],
        'sellers' => [
            'min_order_paise' => ['min_order', true],
            'delivery_fee_paise' => ['delivery_fee', false],
        ],
        'seller_ledger_entries' => ['amount_paise' => ['amount', false]],
        'seller_subscriptions' => ['price_paise' => ['price', false]],
        'subscription_plans' => ['price_paise' => ['price', false]],
        'super_categories' => ['min_order_paise' => ['min_order', false]],
        'withdrawal_requests' => ['amount_paise' => ['amount', false]],
    ];

    public function up(): void
    {
        Schema::table('subscription_plans', fn (Blueprint $t) => $t->dropIndex(['is_active', 'price_paise']));

        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns): void {
                foreach ($columns as $old => [$new, $nullable]) {
                    $column = $t->decimal($new, 12, 2);
                    $nullable ? $column->nullable() : $column->default(0);
                }
            });

            $copy = [];
            foreach ($columns as $old => [$new]) {
                // 100.0 keeps the division exact on MySQL and fractional on SQLite.
                $copy[$new] = DB::raw("{$old} / 100.0");
            }
            DB::table($table)->update($copy);

            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(array_keys($columns)));
        }

        Schema::table('subscription_plans', fn (Blueprint $t) => $t->index(['is_active', 'price']));
    }

    public function down(): void
    {
        Schema::table('subscription_plans', fn (Blueprint $t) => $t->dropIndex(['is_active', 'price']));

        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns): void {
                foreach ($columns as $old => [$new, $nullable]) {
                    $column = $t->unsignedBigInteger($old);
                    $nullable ? $column->nullable() : $column->default(0);
                }
            });

            $copy = [];
            foreach ($columns as $old => [$new]) {
                $copy[$old] = DB::raw("ROUND({$new} * 100)");
            }
            DB::table($table)->update($copy);

            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(array_column($columns, 0)));
        }

        Schema::table('subscription_plans', fn (Blueprint $t) => $t->index(['is_active', 'price_paise']));
    }
};
