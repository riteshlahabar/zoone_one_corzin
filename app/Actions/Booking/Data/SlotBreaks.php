<?php

declare(strict_types=1);

namespace App\Actions\Booking\Data;

use App\Booking\ClockTime;
use App\Models\ProviderSlot;

/**
 * The breaks of the slot form: none, one or several times inside the working
 * time that no slot may touch. They only shape the start times made, so they
 * are not stored.
 */
final class SlotBreaks
{
    public const MAX = 5;

    /**
     * One message per wrong field, keyed like the form ("breaks.0.from").
     *
     * @param  array<string, mixed>  $form
     * @return array<string, string>
     */
    public static function errors(array $form): array
    {
        $rows = self::rows($form);

        if (count($rows) > self::MAX) {
            return ['breaks' => 'Add at most '.self::MAX.' breaks.'];
        }

        [$open, $close] = self::workingTime($form);
        $errors = $before = [];

        foreach ($rows as $i => ['from' => $from, 'to' => $to]) {
            $fromError = match (true) {
                ! ClockTime::isValid($from) => 'Enter when the break starts.',
                $open !== null && ($from < $open || $from >= $close) => self::outside('start', $open, $close),
                default => null,
            };
            $toError = match (true) {
                ! ClockTime::isValid($to) => 'Enter when the break ends.',
                ClockTime::isValid($from) && $to <= $from => 'The break must end after it starts.',
                $open !== null && $fromError === null && $to > $close => self::outside('end', $open, $close),
                default => null,
            };

            if ($fromError === null && $toError === null) {
                foreach ($before as $n => $other) {
                    if ($from < $other['to'] && $to > $other['from']) {
                        $fromError = 'This break overlaps break '.($n + 1).'.';
                        break;
                    }
                }

                $before[$i] = ['from' => $from, 'to' => $to];
            }

            $errors["breaks.{$i}.from"] = $fromError;
            $errors["breaks.{$i}.to"] = $toError;
        }

        return array_filter($errors);
    }

    /**
     * The breaks of a form without errors, earliest first.
     *
     * @param  array<string, mixed>  $form
     * @return list<array{from: string, to: string}>
     */
    public static function from(array $form): array
    {
        $rows = self::rows($form);
        usort($rows, fn (array $a, array $b): int => $a['from'] <=> $b['from']);

        return $rows;
    }

    /** @return list<array{from: mixed, to: mixed}> */
    private static function rows(array $form): array
    {
        $given = is_array($form['breaks'] ?? null) ? array_values($form['breaks']) : [];

        return array_map(fn (mixed $row): array => [
            'from' => is_array($row) ? ($row['from'] ?? '') : '',
            'to' => is_array($row) ? ($row['to'] ?? '') : '',
        ], $given);
    }

    /** @return array{?string, ?string} both null while the working time itself is wrong */
    private static function workingTime(array $form): array
    {
        $open = $form['from_time'] ?? null;
        $close = $form['to_time'] ?? null;

        return ClockTime::isValid($open) && ClockTime::isValid($close) && $close > $open ? [$open, $close] : [null, null];
    }

    private static function outside(string $verb, string $open, string $close): string
    {
        return "The break must {$verb} inside the working time, ".ProviderSlot::clock($open).' to '.ProviderSlot::clock($close).'.';
    }
}
