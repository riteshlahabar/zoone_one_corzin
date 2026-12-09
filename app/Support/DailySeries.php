<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Buckets money rows into Indian calendar days for the report overview chart.
 *
 * Bucketed here, in PHP, rather than with a driver-specific GROUP BY: the
 * day expression is written differently on SQLite and MySQL, and the
 * series must include days with no sales. The window is bounded by the
 * caller (at most a quarter), so the row count stays small.
 */
final class DailySeries
{
    /**
     * @param  Collection<int, object>  $orders  delivered_at, grand_total_paise, commission_total_paise
     * @param  Collection<int, object>  $subscriptions  decided_at, price_paise
     * @return list<array{day: CarbonImmutable, gmv: int, commission: int, subscriptions: int}>
     */
    public static function build(CarbonImmutable $from, CarbonImmutable $to, Collection $orders, Collection $subscriptions): array
    {
        $days = [];

        for ($day = $from->setTimezone(IstDate::TIMEZONE)->startOfDay(); $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            $days[$day->format('Y-m-d')] = ['day' => $day, 'gmv' => 0, 'commission' => 0, 'subscriptions' => 0];
        }

        foreach ($orders as $order) {
            $key = self::istDay($order->delivered_at);

            if (isset($days[$key])) {
                $days[$key]['gmv'] += (int) $order->grand_total_paise;
                $days[$key]['commission'] += (int) $order->commission_total_paise;
            }
        }

        foreach ($subscriptions as $subscription) {
            $key = self::istDay($subscription->decided_at);

            if (isset($days[$key])) {
                $days[$key]['subscriptions'] += (int) $subscription->price_paise;
            }
        }

        return array_values($days);
    }

    /** Raw column values are an IST wall-clock reading (see IstDate), so they are read as IST. */
    private static function istDay(mixed $stamp): string
    {
        return CarbonImmutable::parse((string) $stamp, IstDate::TIMEZONE)->format('Y-m-d');
    }
}
