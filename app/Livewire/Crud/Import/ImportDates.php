<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Import;

use App\Support\IstDate;

/**
 * Puts the dates of an import row in the one format its rules name, before
 * they are checked. A file may hold dd/mm/yyyy, the dd-mm-yyyy of older
 * exports and samples, or a date a spreadsheet saved again, and a time on a
 * 12-hour or a 24-hour clock. What is not a real date stays as it is, for the
 * rule to refuse.
 */
final class ImportDates
{
    private const RULE = 'date_format:';

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    public static function inRuleFormat(array $row, array $rules): array
    {
        foreach ($rules as $column => $list) {
            $format = self::formatIn(is_string($list) ? explode('|', $list) : (array) $list);

            if ($format !== null && isset($row[$column])) {
                $row[$column] = IstDate::tryParse($row[$column])?->format($format) ?? $row[$column];
            }
        }

        return $row;
    }

    /** @param  array<mixed>  $rules */
    private static function formatIn(array $rules): ?string
    {
        foreach ($rules as $rule) {
            if (is_string($rule) && str_starts_with($rule, self::RULE)) {
                return substr($rule, strlen(self::RULE));
            }
        }

        return null;
    }
}
