<?php

declare(strict_types=1);

namespace App\Support;

/**
 * An item's seller-written specifications: typed as one "Label: Value" per
 * line, stored as a list of {label, value} rows, shown as the product page's
 * Specifications grid.
 */
final class SpecificationList
{
    public const MAX_ROWS = 20;

    public const MAX_LABEL = 60;

    public const MAX_VALUE = 200;

    /** @return list<array{label: string, value: string}> */
    public static function parse(string $text): array
    {
        $rows = [];

        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }

            [$label, $value] = array_map('trim', explode(':', $line, 2));

            if ($label !== '' && $value !== '') {
                $rows[] = ['label' => $label, 'value' => $value];
            }
        }

        return $rows;
    }

    /** @param  list<array{label: string, value: string}>|null  $rows */
    public static function toText(?array $rows): string
    {
        return implode("\n", array_map(
            fn (array $row): string => $row['label'].': '.$row['value'],
            $rows ?? [],
        ));
    }

    /**
     * The first problem with the typed text, or null when it is fine — so the
     * form can show one message under the field.
     */
    public static function problem(string $text): ?string
    {
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\R/', $text) ?: []),
            fn (string $line) => $line !== '',
        ));

        if (count($lines) > self::MAX_ROWS) {
            return 'Keep it to '.self::MAX_ROWS.' specification lines or fewer.';
        }

        foreach ($lines as $n => $line) {
            [$label, $value] = array_pad(array_map('trim', explode(':', $line, 2)), 2, '');

            if (! str_contains($line, ':') || $label === '' || $value === '') {
                return 'Line '.($n + 1).' needs a label and a value, like "Weight: 500 g".';
            }

            if (mb_strlen($label) > self::MAX_LABEL || mb_strlen($value) > self::MAX_VALUE) {
                return 'Line '.($n + 1).' is too long — labels up to '.self::MAX_LABEL
                    .' characters, values up to '.self::MAX_VALUE.'.';
            }
        }

        return null;
    }
}
