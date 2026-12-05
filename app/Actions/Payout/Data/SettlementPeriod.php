<?php

declare(strict_types=1);

namespace App\Actions\Payout\Data;

use App\Exceptions\PayoutBlockedException;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * The window a settlement covers, held as two IST calendar days.
 *
 * Two representations, and the reason they are both here: the `date` columns
 * store the days a human picked, while the order query needs the UTC instants
 * those days span. Midnight on the 1st in Kolkata is 18:30 UTC on the last of
 * the month before, so a settlement built on UTC days would pay the first 5½
 * hours of every period into the wrong one — the same trap the earnings
 * screens avoid, solved once here.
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

    /** The first instant of the window, ready for a where on a UTC column. */
    public function fromUtc(): CarbonImmutable
    {
        return $this->start->utc();
    }

    /** The last instant of the window, inclusive. */
    public function toUtc(): CarbonImmutable
    {
        return $this->end->utc();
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
