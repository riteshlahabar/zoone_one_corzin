<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Data;

use App\Booking\ClockTime;
use App\Exceptions\TableBookingRefusedException;
use App\Support\IstDate;
use App\Support\TradingHours;
use App\TableBooking\TableSlotOptions;
use Carbon\CarbonImmutable;

/**
 * What a restaurant asked for on the slot form: which dates (or, repeating,
 * which weekdays between two dates), which start times and what customers
 * may book in them (Table only, Table + order food now). Slots last
 * `length` minutes with `gap` minutes between them, breaks left out: with a
 * 1 hour slot, gap 0 gives 07:00, 08:00, 09:00 and gap 30 gives 07:00,
 * 08:30, 10:00. Built only through from(), so a plan that exists is valid.
 */
final readonly class TableSlotPlan
{
    /** Longest range of separate dates made in one go. */
    public const MAX_DAYS = 92;

    /** How far ahead any date may be. */
    public const MAX_AHEAD_DAYS = 365;

    public const MAX_SLOTS = 1000;

    /** Longest gap between two slots, in minutes. */
    public const MAX_GAP = 180;

    /** How long one slot lasts. */
    public const LENGTHS = [30 => '30 minutes', 45 => '45 minutes', 60 => '1 hour', 90 => '1 hour 30 minutes', 120 => '2 hours', 150 => '2 hours 30 minutes', 180 => '3 hours'];

    /**
     * @param  list<int>  $weekdays  ISO 1–7
     * @param  list<string>  $times  "19:00"
     * @param  list<array{from: string, to: string}>  $breaks  earliest first
     * @param  array{allows_table_only: bool, allows_food_now: bool}  $options  what customers may book (TableSlotOptions)
     */
    private function __construct(
        public CarbonImmutable $from,
        public ?CarbonImmutable $to,
        public bool $weekly,
        public array $weekdays,
        public array $times,
        public int $length,
        public int $tables,
        public array $breaks,
        public array $options,
    ) {}

    /**
     * @param  array<string, mixed>  $form
     * @param  int  $activeTables  the most tables one slot may offer
     */
    public static function from(array $form, int $activeTables): self
    {
        foreach (self::errors($form, $activeTables) as $field => $message) {
            throw new TableBookingRefusedException($message, $field);
        }

        return new self(
            IstDate::tryParse($form['from'])->startOfDay(),
            IstDate::tryParse($form['to'] ?? '')?->startOfDay(),
            (bool) ($form['weekly'] ?? false),
            self::weekdays($form),
            self::times($form),
            self::whole($form['length']),
            self::whole($form['tables']),
            TableSlotBreaks::from($form),
            TableSlotOptions::columns($form['options'] ?? null),
        );
    }

    /**
     * One message per wrong field, in the order of the form.
     *
     * @param  array<string, mixed>  $form
     * @return array<string, string>
     */
    public static function errors(array $form, int $activeTables): array
    {
        $weekly = (bool) ($form['weekly'] ?? false);
        $from = IstDate::tryParse($form['from'] ?? '');
        $to = IstDate::tryParse($form['to'] ?? '');
        $toBlank = ($form['to'] ?? '') === '' || ($form['to'] ?? null) === null;
        $last = IstDate::today()->addDays(self::MAX_AHEAD_DAYS);
        $days = self::weekdays($form);

        $errors = array_filter([
            'from' => match (true) {
                $from === null => 'Pick the from date.',
                $from < IstDate::today() => 'The from date must be today or later.',
                $from > $last => 'The from date can be at most one year ahead.',
                default => null,
            },
            'to' => match (true) {
                $toBlank => $weekly ? null : 'Pick the to date. Use the same date for one day.',
                $to === null => 'Pick a valid to date.',
                $from !== null && $to < $from => 'The to date cannot be before the from date.',
                $to > $last => 'The to date can be at most one year ahead.',
                ! $weekly && $from !== null && $from->diffInDays($to) >= self::MAX_DAYS => 'Choose at most '.self::MAX_DAYS.' days at a time, or tick Repeat every week.',
                default => null,
            },
            'days' => $days === [] ? 'Choose at least one day of the week.' : null,
            'from_time' => ClockTime::isValid($form['from_time'] ?? null) ? null : 'Enter the time of the first slot.',
            'to_time' => match (true) {
                ! ClockTime::isValid($form['to_time'] ?? null) => 'Enter the time the last slot must end by.',
                ClockTime::isValid($form['from_time'] ?? null) && $form['to_time'] <= $form['from_time'] => 'The to time must be after the from time.',
                default => null,
            },
            ...TableSlotBreaks::errors($form),
            'length' => isset(self::LENGTHS[self::whole($form['length'] ?? null)]) ? null : 'Choose how long each slot lasts.',
            'gap' => self::gapError($form['gap'] ?? null),
            'tables' => self::tablesError($form['tables'] ?? null, $activeTables),
            'options' => TableSlotOptions::error($form['options'] ?? null),
        ]);

        if ($errors !== []) {
            return $errors;
        }

        $times = count(self::times($form));
        $dates = count(self::datesOf($from, $weekly ? self::firstWeek($from, $to) : $to, $days));

        return array_filter([
            'days' => $dates === 0 ? 'None of these days falls between the two dates.' : null,
            'to_time' => match (true) {
                $times > 0 => null,
                TableSlotBreaks::from($form) === [] => 'The time between is shorter than one slot.',
                default => 'No slot fits between these times and breaks.',
            },
            'to' => $dates * $times > self::MAX_SLOTS ? 'That makes more than '.self::MAX_SLOTS.' slots. Choose fewer dates or a longer slot.' : null,
        ]);
    }

    public static function gapError(mixed $gap): ?string
    {
        return match (true) {
            $gap === null || $gap === '' => 'Enter the gap between slots in minutes. Use 0 for back to back.',
            ! self::isWhole($gap) || (int) $gap > self::MAX_GAP => 'Enter the gap as whole minutes from 0 to '.self::MAX_GAP.'.',
            default => null,
        };
    }

    /** No slot offers more tables than the restaurant has switched on. */
    public static function tablesError(mixed $tables, int $activeTables): ?string
    {
        return match (true) {
            $activeTables < 1 => 'Switch on at least one table first: a slot cannot offer more tables than you have.',
            self::whole($tables) < 1 || self::whole($tables) > $activeTables => 'Enter between 1 and '.$activeTables.' tables, the number of active tables you have.',
            default => null,
        };
    }

    /** @return list<CarbonImmutable> the dates to make, or for a weekly plan the first date of each weekday */
    public function dates(): array
    {
        return self::datesOf($this->from, $this->weekly ? self::firstWeek($this->from, $this->to) : $this->to, $this->weekdays);
    }

    private static function firstWeek(CarbonImmutable $from, ?CarbonImmutable $to): CarbonImmutable
    {
        $week = $from->addDays(6);

        return $to !== null && $to < $week ? $to : $week;
    }

    /** @return list<CarbonImmutable> */
    private static function datesOf(CarbonImmutable $from, CarbonImmutable $to, array $weekdays): array
    {
        $dates = [];

        for ($day = $from->startOfDay(); $day <= $to; $day = $day->addDay()) {
            if (in_array($day->isoWeekday(), $weekdays, true)) {
                $dates[] = $day;
            }
        }

        return $dates;
    }

    /** @return list<string> every start whose slot ends by the to time and touches no break */
    private static function times(array $form): array
    {
        $length = self::whole($form['length']);
        $step = $length + (int) $form['gap'];
        $at = ClockTime::minutes($form['from_time']);
        $times = [];

        // Up to each break, then on from its end; last, up to the to time.
        foreach ([...TableSlotBreaks::from($form), ['from' => $form['to_time'], 'to' => $form['to_time']]] as $break) {
            for ($until = ClockTime::minutes($break['from']); $at + $length <= $until; $at += $step) {
                $times[] = ClockTime::of($at);
            }

            $at = max($at, ClockTime::minutes($break['to']));
        }

        return $times;
    }

    /** @return list<int> */
    private static function weekdays(array $form): array
    {
        $given = is_array($form['days'] ?? null) ? array_map(self::whole(...), $form['days']) : [];

        return array_values(array_intersect(array_keys(TradingHours::DAY_NAMES), $given));
    }

    private static function isWhole(mixed $value): bool
    {
        return is_int($value) ? $value >= 0 : is_string($value) && ctype_digit($value);
    }

    private static function whole(mixed $value): int
    {
        return self::isWhole($value) ? (int) $value : 0;
    }
}
