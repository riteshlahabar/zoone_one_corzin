<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

use App\Actions\Seller\Data\Concerns\NormalisesWallClock;
use App\Support\Money;
use App\Support\TradingHours;

/**
 * Weekly trading hours and the order floor. Times are IST wall-clock, stored
 * as HH:mm:ss; an overnight window (opens 18:00, closes 02:00) is legitimate.
 *
 * Input keys per weekday use the day's short prefix: mon_opens, mon_closes,
 * mon_closed … sun_closed (see self::PREFIXES).
 */
final readonly class StoreTimingsData
{
    use NormalisesWallClock;

    /** ISO weekday => form key prefix. */
    public const PREFIXES = [1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat', 7 => 'sun'];

    /**
     * @param  array<int, array{opens_at: string, closes_at: string, is_closed: bool}>  $days  keyed by ISO weekday
     */
    public function __construct(
        public array $days,
        public ?Money $minOrder,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $days = [];

        foreach (self::PREFIXES as $weekday => $prefix) {
            $days[$weekday] = [
                'opens_at' => self::wallClock($input["{$prefix}_opens"] ?? TradingHours::DEFAULT_OPENS),
                'closes_at' => self::wallClock($input["{$prefix}_closes"] ?? TradingHours::DEFAULT_CLOSES),
                'is_closed' => (bool) ($input["{$prefix}_closed"] ?? false),
            ];
        }

        $minOrder = trim((string) ($input['min_order_rupees'] ?? ''));

        return new self(
            days: $days,
            minOrder: $minOrder === '' ? null : Money::fromRupees($minOrder),
        );
    }
}
