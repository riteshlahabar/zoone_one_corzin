<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Models\DiningTable;
use App\Models\TableBookingSlot;
use Carbon\CarbonImmutable;

/**
 * The time slots one party can book on one day, each with the smallest free
 * table that seats it, the ids of the tables taken in it (TableChooser) and
 * the slot it is in (what may be booked there); or, when there is none, why.
 * `field` is the form field to change.
 */
final readonly class TableAvailability
{
    public const TAKEN = 'That time is not free any more. Please choose another time.';

    /** @param  array<string, array{start: CarbonImmutable, end: CarbonImmutable, table: DiningTable, taken: list<int>, slot: TableBookingSlot}>  $times  by H:i */
    private function __construct(
        public array $times,
        public ?string $notice = null,
        public string $field = 'time',
        public bool $callRestaurant = false,
    ) {}

    /** @param  array<string, array{start: CarbonImmutable, end: CarbonImmutable, table: DiningTable, taken: list<int>, slot: TableBookingSlot}>  $times */
    public static function of(array $times): self
    {
        return new self($times);
    }

    public static function none(string $notice, string $field, bool $callRestaurant = false): self
    {
        return new self([], $notice, $field, $callRestaurant);
    }
}
