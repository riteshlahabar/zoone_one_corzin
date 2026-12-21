<?php

declare(strict_types=1);

namespace App\Places;

use App\Models\PlaceWeeklyHour;
use App\Support\IstDateReader;

/**
 * One day's hours as one cell of an import file: "09:00 AM - 09:00 PM", "Closed",
 * "Open 24 hours", or blank for not known. It reads back what the export writes,
 * and the 24-hour "09:00-21:00" of older files.
 */
final class OpeningHoursText
{
    private const TIME = '(?:(?:0?[1-9]|1[0-2]):[0-5]\d\s*[ap]m|(?:[01]\d|2[0-3]):[0-5]\d)';

    public const PATTERN = '/^(?:closed|(?:open )?24 hours|'.self::TIME.'\s*[-–]\s*'.self::TIME.')$/iu';

    /** @return array{opens: string, closes: string, closed: bool} the form's values for the day */
    public static function parse(string $text): array
    {
        $text = mb_strtolower(trim($text));

        if ($text === 'closed') {
            return ['opens' => '', 'closes' => '', 'closed' => true];
        }

        if (str_ends_with($text, '24 hours')) {
            return ['opens' => '00:00', 'closes' => '23:59', 'closed' => false];
        }

        $ends = preg_match(self::PATTERN, $text) === 1 ? preg_split('/\s*[-–]\s*/u', $text) : ['', ''];

        return ['opens' => self::clock($ends[0]), 'closes' => self::clock($ends[1]), 'closed' => false];
    }

    /** "9:00 pm" as the "21:00" the form holds. */
    private static function clock(string $time): string
    {
        return substr((string) IstDateReader::clock($time), 0, 5);
    }

    /** @param  iterable<PlaceWeeklyHour>  $hours */
    public static function on(iterable $hours, int $weekday): string
    {
        foreach ($hours as $day) {
            if ($day->weekday === $weekday) {
                return $day->label();
            }
        }

        return '';
    }
}
