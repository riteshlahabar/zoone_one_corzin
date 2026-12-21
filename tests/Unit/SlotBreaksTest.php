<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Actions\Booking\Data\SlotPlan;
use App\Support\IstDate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Start times of the slot form around its breaks. */
final class SlotBreaksTest extends TestCase
{
    #[DataProvider('plans')]
    public function test_no_slot_touches_a_break(array $breaks, string $expected): void
    {
        $this->assertSame($expected, implode(' ', SlotPlan::from($this->form($breaks))->times));
    }

    /** @return array<string, array{0: list<array{0: string, 1: string}>, 1: string}> */
    public static function plans(): array
    {
        return [
            'none' => [[], '09:00 10:00 11:00 12:00 13:00 14:00 15:00 16:00'],
            'one' => [[['13:00', '14:00']], '09:00 10:00 11:00 12:00 14:00 15:00 16:00'],
            'off the grid' => [[['12:30', '13:15']], '09:00 10:00 11:00 13:15 14:15 15:15'],
            'several, any order' => [[['15:00', '15:30'], ['11:00', '11:15']], '09:00 10:00 11:15 12:15 13:15 15:30'],
            'at both edges' => [[['09:00', '10:00'], ['16:00', '17:00']], '10:00 11:00 12:00 13:00 14:00 15:00'],
        ];
    }

    #[DataProvider('mistakes')]
    public function test_each_wrong_break_field_is_named(array $breaks, array $fields): void
    {
        $this->assertSame($fields, array_keys(SlotPlan::errors($this->form($breaks))));
    }

    /** @return array<string, array{0: list<array{0: string, 1: string}>, 1: list<string>}> */
    public static function mistakes(): array
    {
        return [
            'blank' => [[['', '']], ['breaks.0.from', 'breaks.0.to']],
            'ends before it starts' => [[['14:00', '13:00']], ['breaks.0.to']],
            'before the working time' => [[['08:00', '10:00']], ['breaks.0.from']],
            'after the working time' => [[['16:00', '18:00']], ['breaks.0.to']],
            'overlapping' => [[['12:00', '13:00'], ['12:30', '14:00']], ['breaks.1.from']],
            'the whole day' => [[['09:00', '17:00']], ['to_time']],
            'too many' => [array_fill(0, 6, ['12:00', '12:10']), ['breaks']],
        ];
    }

    /** @return array<string, mixed> */
    private function form(array $breaks): array
    {
        $date = IstDate::today()->addDay()->format('Y-m-d');

        return [
            'from' => $date, 'to' => $date, 'days' => range(1, 7), 'from_time' => '09:00', 'to_time' => '17:00', 'interval' => 60, 'capacity' => 1,
            'breaks' => array_map(fn (array $b): array => ['from' => $b[0], 'to' => $b[1]], $breaks),
        ];
    }
}
