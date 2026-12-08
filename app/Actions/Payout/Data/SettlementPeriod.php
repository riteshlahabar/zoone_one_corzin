<?php

declare(strict_types=1);

namespace App\Actions\Payout\Data;

use App\Exceptions\PayoutBlockedException;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * The window a settlement covers, held as two IST calendar days.
 *
 * The bounds must be read in the same clock the column was written in, and
 * `delivered_at` is written by IstDate::now() under APP_TIMEZONE=Asia/Kolkata,
 * so the stored value is an IST wall-clock reading — never a UTC instant.
 *
 * These bounds used to be converted with ->utc() before the query. That moved
 * the end of a day back to 18:29:59 of the same date, so every order delivered
 * between 18:30 and midnight IST fell outside its own period and was swept
 * into the next one: peak evening trade, silently unsettled on a single-day
 * run. Converting is right only once the columns actually hold UTC; until
 * then, comparing an IST column to a UTC bound is comparing two clocks.
 */
final readonly class SettlementPeriod
{
    private function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {}

    /**
     * From what an admin typed: dd-mm-yyyy, inclusive at both ends.
     *
     * @throws PayoutBlockedException
     */
    public static function between(string $from, string $to): self
    {
        $start = IstDate::parseDate($from);
        $end = IstDate::parseDate($to);

        if ($start === null || $end === null || $end->lessThan($start)) {
            throw PayoutBlockedException::invalidPeriod();
        }

        // A period that has not finished would settle orders still arriving in
        // it, and the unique key would then refuse the proper run.
        if ($end->greaterThan(IstDate::today())) {
            throw PayoutBlockedException::futurePeriod();
        }

        return new self($start, $end->endOfDay());
    }

    /** Midnight opening the window, in the clock the columns are written in. */
    public function from(): CarbonImmutable
    {
        return $this->start;
    }

    /** The last instant of the window, inclusive, in that same clock. */
    public function to(): CarbonImmutable
    {
        return $this->end;
    }

    /** @return array<string, string> The two date columns, as IST days. */
    public function toAttributes(): array
    {
        return [
            'period_start' => $this->start->format('Y-m-d'),
            'period_end' => $this->end->format('Y-m-d'),
        ];
    }

    /** dd-mm-yyyy to dd-mm-yyyy, for a heading or an export cell. */
    public function label(): string
    {
        return IstDate::date($this->start).' to '.IstDate::date($this->end);
    }
}
