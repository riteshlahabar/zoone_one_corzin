<?php

declare(strict_types=1);

namespace App\Repositories;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

/**
 * A delivered order's money less its refunded products, as SQL for lists and
 * sums. Every expression is a fixed string over the outer `orders` or
 * `order_lines` row; nothing from outside is ever put into one.
 *
 * The commission share follows App\Support\Refund\RefundedLine: prorated over
 * every unit of the line refunded so far, in one request or several, and
 * rounded down to whole paise once. (x - x % n) / n is that division on MySQL
 * and SQLite alike.
 */
final class NetOfRefunds
{
    private const REFUNDED_LINES = 'FROM refund_request_lines rl'
        ." INNER JOIN refund_requests rr ON rr.id = rl.refund_request_id AND rr.status = 'approved'"
        .' INNER JOIN order_lines ol ON ol.id = rl.order_line_id';

    private const OF_ORDER = self::REFUNDED_LINES." WHERE orders.status = 'delivered' AND rr.order_id = orders.id";

    private const OF_LINE = self::REFUNDED_LINES.' WHERE rl.order_line_id = order_lines.id';

    private const AMOUNT = '(SELECT COALESCE(SUM(rl.amount), 0) '.self::OF_ORDER.')';

    /** Units of one line refunded by every approved request, and their commission. */
    private const ORDER_LINE_UNITS = '(SELECT COALESCE(SUM(rl.qty), 0) '.self::REFUNDED_LINES.' WHERE rl.order_line_id = cl.id)';

    private const COMMISSION_SHARE = '(ROUND(cl.commission * 100) * '.self::ORDER_LINE_UNITS
        .' - (ROUND(cl.commission * 100) * '.self::ORDER_LINE_UNITS.') % cl.quantity) / cl.quantity / 100.0';

    private const COMMISSION = '(SELECT COALESCE(SUM('.self::COMMISSION_SHARE.'), 0) FROM order_lines cl'
        ." WHERE orders.status = 'delivered' AND cl.order_id = orders.id)";

    /** Goods after the coupon. */
    public const SALE = '(orders.items_total - orders.discount - '.self::AMOUNT.')';

    public const GRAND_TOTAL = '(orders.grand_total - '.self::AMOUNT.')';

    public const COMMISSION_TOTAL = '(orders.commission_total - '.self::COMMISSION.')';

    public const SELLER_PAYOUT = '(orders.seller_payout - '.self::AMOUNT.' + '.self::COMMISSION.')';

    /** One line of a delivered order: units, before the coupon, after it, and commission. */
    public const LINE_UNITS = '(order_lines.quantity - (SELECT COALESCE(SUM(rl.qty), 0) '.self::OF_LINE.'))';

    public const LINE_TOTAL = '(order_lines.line_total - (SELECT COALESCE(SUM(rl.qty * ol.unit_price), 0) '.self::OF_LINE.'))';

    public const LINE_PAID = '(order_lines.line_total - order_lines.discount - (SELECT COALESCE(SUM(rl.amount), 0) '.self::OF_LINE.'))';

    public const LINE_COMMISSION = '(order_lines.commission - (SELECT '.self::COMMISSION_SHARE.' FROM order_lines cl WHERE cl.id = order_lines.id))';

    /** What went back to the customer, for some products or the whole order; null when nothing did. */
    private const REFUNDED = "COALESCE((SELECT SUM(rr.approved_amount) FROM refund_requests rr WHERE rr.order_id = orders.id AND rr.status = 'approved'),"
        ." (SELECT SUM(p.amount) FROM payments p WHERE p.order_id = orders.id AND p.status = 'refunded'))";

    /** The statuses of CommissionStage::NotEarned: the store keeps nothing of such an order. */
    private const NOT_EARNED = "orders.status IN ('rejected', 'cancelled', 'refunded')";

    /** Order's refunded_paise, net_commission_paise and net_payout_paise read these. */
    public const LIST_COLUMNS = self::REFUNDED.' as refunded_rupees, '
        .'CASE WHEN '.self::NOT_EARNED.' THEN 0 ELSE '.self::COMMISSION_TOTAL.' END as net_commission_rupees, '
        .'CASE WHEN '.self::NOT_EARNED.' THEN 0 ELSE '.self::SELLER_PAYOUT.' END as net_payout_rupees';

    /** For sum() and withSum(), which take a column name or an Expression. */
    public static function column(string $expression): Expression
    {
        return DB::raw($expression);
    }
}
