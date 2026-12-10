<?php

declare(strict_types=1);

/*
 * Refund / return requests on delivered orders. The window is counted from
 * orders.delivered_at; once it passes the customer no longer sees the button
 * and RequestRefundAction refuses.
 */
return [
    'window_days' => (int) env('REFUND_WINDOW_DAYS', 2),
];
