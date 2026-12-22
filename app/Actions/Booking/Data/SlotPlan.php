<?php

declare(strict_types=1);

namespace App\Actions\Booking\Data;

use App\Booking\ClockTime;
use App\Exceptions\BookingBlockedException;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * What a provider asked for on the slot form: which dates (or, repeating,
 * which weekdays between two dates) and which start times, breaks left out.
 * Built only through from(), so a plan that exists is valid.
 */
final readonly class SlotPlan
{
    /** Longest range of separate dates made in one go. */
    public const MAX_DAYS = 92;

    /** How far ahead any date may be. */
    public const MAX_AHEAD_DAYS = 365;

    public const MAX_SLOTS = 1000;

    public const MAX_CAPACITY = 20;

    /** Minutes between two start times. */
    public const INTERVALS = [15 => '15 minutes', 30 => '30 minutes', 45 => '45 minutes', 60 => '1 hour', 90 => '1 hour 30 minutes', 120 => '2 hours', 180 => '3 hours', 240 => '4 hours'];

    /**
     * @param  list<int>  $weekdays  ISO 1–7
     * @param  list<string>  $times  "09:00"
     * @param  int  $interval  minutes one slot lasts
     * @param  list<array{from: string, to: string}>  $breaks  earliest first
     */
    private function __construct(
        public CarbonImmutable $from,
        public ?CarbonImmutable $to,
        public bool $weekly,
        public array $weekdays,
        public array $times,
        public int $capacity,
        public int $interval,
        public array $breaks,
    ) {}

    /** @param array<string, mixed> $form */
    public static function from(array $form): self
    {
        foreach (self::errors($form) as $field => $message) {
            throw new BookingBlockedException($message, $field);
        }

        $weekly = (bool) ($form['weekly'] ?? false);

        return new self(
            IstDate::tryParse($form['from'])->startOfDay(),
            IstDate::tryParse($form['to'] ?? '')?->startOfDay(),
            $weekly,
            self::weekdays($form),
            self::times($form),
            (int) $form['capacity'],
            self::whole($form['interval']),
            SlotBreaks::from($form),
        );
    }

    /**
     * One message per wrong field, in the order of the form.
     *
     * @param  array<string, mixed>  $form
     * @return array<string, string>
     */
    public static function errors(array $form): array
    {
        $weekly = (bool) ($form['weekly'] ?? false);
        $from = IstDate::tryParse($form['from'] ?? '');
        $to = IstDate::tryParse($form['to'] ?? '');
        $toBlank = ($form['to'] ?? '') === '' || ($form['to'] ?? null) === null;
        $last = IstDate::today()->addDays(self::MAX_AHEAD_DAYS);
        $days = self::weekdays($form);

        $errors = [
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
            'from_time' => ClockTime::isValid($form['from_time'] ?? null) ? null : 'Enter the from time.',
            'to_time' => match (true) {
                ! ClockTime::isValid($form['to_time'] ?? null) => 'Enter the to time.',
                ClockTime::isValid($form['from_time'] ?? null) && $form['to_time'] <= $form['from_time'] => 'The to time must be after the from time.',
                default => null,
            },
            ...SlotBreaks::errors($form),
            'interval' => self::intervalError($form['interval'] ?? null),
            'capacity' => self::capacityError($form['capacity'] ?? null),
        ];
        $errors = array_filter($errors);

        if ($errors !== []) {
            return $errors;
        }

        $times = count(self::times($form));
        $dates = count(self::datesOf($from, $weekly ? self::firstWeek($from, $to) : $to, $days));

        return array_filter([
            'days' => $dates === 0 ? 'None of these days falls between the two dates.' : null,
            'to_time' => match (true) {
                $times > 0 => null,
                SlotBreaks::from($form) === [] => 'The time between is shorter than one slot.',
                default => 'No slot fits between these times and breaks.',
            },
            'to' => $dates * $times > self::MAX_SLOTS ? 'That makes more than '.self::MAX_SLOTS.' slots. Choose fewer dates or a longer slot.' : null,
        ]);
    }

    /** The message for a capacity that is not allowed, or null. */
    public static function capacityError(mixed $capacity): ?string
    {
        $capacity = self::whole($capacity);

        return $capacity < 1 || $capacity > self::MAX_CAPACITY
            ? 'Capacity must be between 1 and '.self::MAX_CAPACITY.'.'
            : null;
    }

    /** The message for a slot length that is not offered, or null. */
    public static function intervalError(mixed $interval): ?string
    {
        return isset(self::INTERVALS[self::whole($interval)]) ? null : 'Choose the slot length.';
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
        $step = self::whole($form['interval']);
        $at = ClockTime::minutes($form['from_time']);
        $times = [];

        // Up to each break, then on from its end; last, up to the to time.
        foreach ([...SlotBreaks::from($form), ['from' => $form['to_time'], 'to' => $form['to_time']]] as $break) {
            for ($until = ClockTime::minutes($break['from']); $at + $step <= $until; $at += $step) {
                $times[] = ClockTime::of($at);
            }

            $at = ClockTime::minutes($break['to']);
        }

        return $times;
    }

    /** @return list<int> */
    private static function weekdays(array $form): array
    {
        $given = is_array($form['days'] ?? null) ? array_map(self::whole(...), $form['days']) : [];

        return array_values(array_intersect(array_keys(ProviderSlot::WEEKDAYS), $given));
    }

    private static function whole(mixed $value): int
    {
        return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : 0;
    }
}
