<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Livewire\Crud\Import\ImportDates;
use App\Models\PlaceWeeklyHour;
use App\Models\ProviderSlot;
use App\Places\OpeningHoursText;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Dates are shown as dd/mm/yyyy with a 12-hour clock, and read day first in the new and the old format. */
final class IstDateTest extends TestCase
{
    public function test_dates_and_times_are_shown_in_one_format(): void
    {
        $utc = new \DateTimeImmutable('2026-12-21 09:00:00', new \DateTimeZone('UTC'));

        $this->assertSame(['21/12/2026', '21/12/2026 02:30 PM', '02:30 PM'], [IstDate::date($utc), IstDate::dateTime($utc), IstDate::time($utc)]);
        $this->assertSame(
            ['12:00 AM', '12:00 PM', '11:59 PM', '09:05 AM', '', ''],
            array_map(IstDate::time(...), ['00:00', '12:00:00', '23:59:59', '09:05', '25:00', null]),
        );
        $this->assertSame(['2026-12-21', '2026-12-21T14:30'], [IstDate::forInput($utc), IstDate::forInput($utc, withTime: true)]);
    }

    /** @return array<string, array{string, string}> */
    public static function readable(): array
    {
        return [
            'new date' => ['21/12/2026', '2026-12-21 00:00:00'],
            'old date' => ['21-12-2026', '2026-12-21 00:00:00'],
            'day first, always' => ['05/06/2026', '2026-06-05 00:00:00'],
            'saved again by a spreadsheet' => ['5/6/2026 9:05', '2026-06-05 09:05:00'],
            'new date-time' => ['21/12/2026 02:30 PM', '2026-12-21 14:30:00'],
            'old date-time' => ['21-12-2026 14:30', '2026-12-21 14:30:00'],
            'midnight' => ['21/12/2026 12:00 AM', '2026-12-21 00:00:00'],
            'noon' => ['21/12/2026 12:00 pm', '2026-12-21 12:00:00'],
            'date input' => ['2026-12-21', '2026-12-21 00:00:00'],
            'date-time input' => ['2026-12-21T14:30', '2026-12-21 14:30:00'],
        ];
    }

    #[DataProvider('readable')]
    public function test_a_date_is_read(string $written, string $expected): void
    {
        $this->assertSame($expected, IstDate::tryParse($written)?->format('Y-m-d H:i:s'));
        $this->assertSame($expected, IstDate::parse($written)?->format('Y-m-d H:i:s'));
        $this->assertSame(substr($expected, 0, 10), IstDate::parseDate($written)?->format('Y-m-d'));
    }

    /** @return array<string, array{string}> */
    public static function refused(): array
    {
        return array_map(fn (string $value): array => [$value], array_combine($values = [
            '31/02/2026', '31-02-2026', '2026-02-31', '12/21/2026', '21/12-2026', '21/12/26',
            '21/12/2026 13:00 PM', '21/12/2026 00:30 AM', '21/12/2026 25:00', 'garbage',
        ], $values));
    }

    #[DataProvider('refused')]
    public function test_what_is_not_a_date_is_refused(string $written): void
    {
        $this->assertNull(IstDate::tryParse($written));
        $this->expectException(InvalidFormatException::class);
        IstDate::parse($written);
    }

    public function test_an_import_row_is_put_in_the_format_of_its_rule(): void
    {
        $rules = ['starts_at' => ['required', 'date_format:'.IstDate::DATE_TIME], 'ends_on' => 'nullable|date_format:'.IstDate::DATE, 'title' => ['string']];
        $row = ImportDates::inRuleFormat(['starts_at' => '01-12-2026 21:00', 'ends_on' => '31/02/2026', 'title' => '01-12-2026'], $rules);

        $this->assertSame(['starts_at' => '01/12/2026 09:00 PM', 'ends_on' => '31/02/2026', 'title' => '01-12-2026'], $row);
    }

    public function test_opening_hours_read_back_what_they_write_and_the_old_format(): void
    {
        $day = new PlaceWeeklyHour(['weekday' => 1, 'opens_at' => '18:00:00', 'closes_at' => '02:00:00', 'is_closed' => false]);
        $read = ['opens' => '18:00', 'closes' => '02:00', 'closed' => false];

        $this->assertSame('06:00 PM – 02:00 AM', $day->label());

        foreach ([$day->label(), '18:00 – 02:00', '18:00-02:00', '6:00 pm - 2:00 am'] as $text) {
            $this->assertMatchesRegularExpression(OpeningHoursText::PATTERN, $text);
            $this->assertSame($read, OpeningHoursText::parse($text));
        }

        $this->assertDoesNotMatchRegularExpression(OpeningHoursText::PATTERN, '13:00 PM - 02:00 AM');
    }

    public function test_a_slot_keeps_its_key_apart_from_what_is_shown(): void
    {
        $slot = new ProviderSlot(['starts_at' => '14:30:00']);

        $this->assertSame(['14:30', '02:30 PM'], [$slot->startLabel(), ProviderSlot::clock($slot->startLabel())]);
        $this->assertSame('02:30 PM', IstDate::time(CarbonImmutable::parse('2026-12-21 14:30', IstDate::TIMEZONE)));
    }
}
