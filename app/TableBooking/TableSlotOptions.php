<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * What a customer may book in a table slot, as the restaurant ticked it on
 * the slot: "Table only" (the table's charge is paid) and "Table + order
 * food now" (no charge, the food is paid online). The values match the
 * customer form's choice; the slot stores them as two columns.
 */
final class TableSlotOptions
{
    public const TABLE_ONLY = 'table';

    public const WITH_FOOD = 'food';

    public const LABELS = [self::TABLE_ONLY => 'Table only', self::WITH_FOOD => 'Table + order food now'];

    public const NONE_TICKED = 'Tick at least one: Table only, or Table + order food now.';

    /** What a customer whose choice is not offered at that time is told to do. */
    public const CHOOSE_AGAIN = 'Choose that, or another time.';

    /** @return list<string> the known options among what a form sent, in form order */
    public static function from(mixed $ticked): array
    {
        $ticked = is_array($ticked) ? $ticked : [];

        return array_values(array_filter(array_keys(self::LABELS), fn (string $option): bool => in_array($option, $ticked, true)));
    }

    public static function error(mixed $ticked): ?string
    {
        return self::from($ticked) === [] ? self::NONE_TICKED : null;
    }

    /**
     * The slot columns for the ticked options; refused when none is ticked.
     *
     * @return array{allows_table_only: bool, allows_food_now: bool}
     */
    public static function columns(mixed $ticked, string $field = 'options'): array
    {
        $options = self::from($ticked);

        if ($options === []) {
            throw new TableBookingRefusedException(self::NONE_TICKED, $field);
        }

        return [
            'allows_table_only' => in_array(self::TABLE_ONLY, $options, true),
            'allows_food_now' => in_array(self::WITH_FOOD, $options, true),
        ];
    }

    public static function of(bool $withFood): string
    {
        return $withFood ? self::WITH_FOOD : self::TABLE_ONLY;
    }

    /**
     * Every option any of these slots offers; empty when there is none.
     *
     * @param  iterable<TableBookingSlot>  $slots
     * @return list<string>
     */
    public static function offeredBy(iterable $slots): array
    {
        $offered = [];

        foreach ($slots as $slot) {
            $offered = [...$offered, ...$slot->bookingOptions()];
        }

        return self::from(array_unique($offered));
    }

    /**
     * Refuses table only, or table with food, in a time whose slot was not ticked for it.
     *
     * @param  array{start: CarbonImmutable, slot: TableBookingSlot}  $time  one of TableAvailability::$times
     */
    public static function assertOffered(array $time, bool $withFood, string $field, string $advice): void
    {
        if (! $time['slot']->allows($withFood)) {
            throw new TableBookingRefusedException(self::onlyAt($time['slot'], $time['start']).' '.$advice, $field);
        }
    }

    /** "At 07:00 PM the restaurant takes only “Table only” bookings." */
    public static function onlyAt(TableBookingSlot $slot, CarbonImmutable $start): string
    {
        $labels = array_map(fn (string $option): string => '“'.self::LABELS[$option].'”', $slot->bookingOptions());

        return 'At '.IstDate::time($start).' the restaurant takes only '.implode(' or ', $labels).' bookings.';
    }
}
