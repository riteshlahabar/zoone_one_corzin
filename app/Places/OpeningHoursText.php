<?php

declare(strict_types=1);

namespace App\Places;

use App\Models\PlaceWeeklyHour;

/**
 * One day's hours as one cell of an import file: "09:00-21:00", "Closed",
 * "Open 24 hours", or blank for not known. It reads back what the export writes.
 */
final class OpeningHoursText
{
    public const PATTERN = '/^(?:closed|(?:open )?24 hours|(?:[01]\d|2[0-3]):[0-5]\d\s*[-–]\s*(?:[01]\d|2[0-3]):[0-5]\d)$/iu';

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

        return preg_match('/^(\d{2}:\d{2})\s*[-–]\s*(\d{2}:\d{2})$/u', $text, $time) === 1
            ? ['opens' => $time[1], 'closes' => $time[2], 'closed' => false]
            : ['opens' => '', 'closes' => '', 'closed' => false];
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
