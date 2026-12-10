<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SellerWeeklyHour;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A store's weekly hours plus its holidays, read against an IST clock.
 *
 * The one definition of "within trading hours". The shutter and the store's
 * status are layered on top by Seller::isOpenNow(); the SQL twin of this rule
 * is App\Repositories\Queries\OpenRightNow — change both together.
 *
 *  - A holiday shuts the whole IST calendar date, including the small hours
 *    an overnight window from the evening before would have covered.
 *  - opens_at > closes_at is overnight: open from opens_at today until
 *    closes_at tomorrow.
 *  - A weekday with no row is closed.
 */
final class TradingHours
{
    public const DEFAULT_OPENS = '09:00:00';

    public const DEFAULT_CLOSES = '21:00:00';

    public const DAY_NAMES = [
        1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
        5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday',
    ];

    /** @var Collection<int, SellerWeeklyHour> keyed by ISO weekday */
    private readonly Collection $days;

    /**
     * @param  iterable<SellerWeeklyHour>  $days
     * @param  list<string>  $holidays  Y-m-d dates
     */
    public function __construct(iterable $days, private readonly array $holidays, private readonly CarbonImmutable $now)
    {
        $this->days = collect($days)->keyBy(fn (SellerWeeklyHour $day): int => (int) $day->weekday);
    }

    public function isOpen(): bool
    {
        return $this->openWindow() !== null;
    }

    /** "21:00" — when the window the store is in right now ends; null when shut. */
    public function closesAtLabel(): ?string
    {
        $window = $this->openWindow();

        return $window === null ? null : substr((string) $window->closes_at, 0, 5);
    }

    /** "09:00 – 21:00", "Closed today" or "Closed today (holiday)". */
    public function todayLabel(): string
    {
        if ($this->isHoliday($this->now)) {
            return 'Closed today (holiday)';
        }

        $today = $this->day($this->now);

        return $today === null || $today->is_closed ? 'Closed today' : $today->label();
    }

    /** The soonest holiday from today on, as dd-mm-yyyy; null when none is listed. */
    public function nextHolidayLabel(): ?string
    {
        $today = $this->now->format('Y-m-d');
        $upcoming = array_values(array_filter($this->holidays, fn (string $date): bool => $date >= $today));
        sort($upcoming);

        return $upcoming === [] ? null : CarbonImmutable::createFromFormat('Y-m-d', $upcoming[0])->format(IstDate::DATE);
    }

    /**
     * Seven rows, Monday first, for an hours table.
     *
     * @return list<array{day: string, label: string, today: bool}>
     */
    public function week(): array
    {
        $todayNumber = $this->now->isoWeekday();
        $rows = [];

        foreach (self::DAY_NAMES as $weekday => $name) {
            $rows[] = [
                'day' => $name,
                'label' => $this->days->get($weekday)?->label() ?? 'Closed',
                'today' => $weekday === $todayNumber,
            ];
        }

        return $rows;
    }

    /** The row whose window covers `now`, or null when the store is shut. */
    private function openWindow(): ?SellerWeeklyHour
    {
        if ($this->isHoliday($this->now)) {
            return null;
        }

        $clock = $this->now->format('H:i:s');
        $today = $this->day($this->now);

        if ($today !== null && ! $today->is_closed) {
            $opens = (string) $today->opens_at;
            $closes = (string) $today->closes_at;

            if ($today->isOvernight() ? $clock >= $opens : ($clock >= $opens && $clock <= $closes)) {
                return $today;
            }
        }

        $yesterdayDate = $this->now->subDay();
        $yesterday = $this->day($yesterdayDate);

        if ($yesterday !== null && ! $yesterday->is_closed && $yesterday->isOvernight()
            && ! $this->isHoliday($yesterdayDate) && $clock <= (string) $yesterday->closes_at) {
            return $yesterday;
        }

        return null;
    }

    private function day(CarbonImmutable $date): ?SellerWeeklyHour
    {
        return $this->days->get($date->isoWeekday());
    }

    private function isHoliday(CarbonImmutable $date): bool
    {
        return in_array($date->format('Y-m-d'), $this->holidays, true);
    }
}
