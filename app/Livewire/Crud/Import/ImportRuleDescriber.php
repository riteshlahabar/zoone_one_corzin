<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Import;

use App\Support\FieldLabel;

/**
 * Turns one import column's validation rules into plain words for the sample
 * file's Notes sheet. Read from the same importRules() the import validates
 * with, so the notes cannot drift from what is enforced.
 */
final class ImportRuleDescriber
{
    private const YES_NO = ['0', '1', 'yes', 'no', 'true', 'false'];

    /** @param  array<int, mixed>|string  $rules */
    public function isRequired(array|string $rules): bool
    {
        return $this->presence($this->normalise($rules)) === 'Required';
    }

    /** @param  array<int, mixed>|string  $rules */
    public function presence(array|string $rules): string
    {
        foreach ($this->parsed($this->normalise($rules)) as [$name, $args]) {
            if ($name === 'required') {
                return 'Required';
            }

            if ($name === 'required_without') {
                return 'Required unless '.implode(', ', FieldLabel::map($args)).' is filled';
            }

            if ($name === 'required_if') {
                return 'Required when '.FieldLabel::for($args[0]).' is '.implode(' or ', array_slice($args, 1));
            }
        }

        return 'Optional';
    }

    /** @param  array<int, mixed>|string  $rules */
    public function format(string $column, array|string $rules): string
    {
        $parsed = $this->parsed($this->normalise($rules));
        $names = array_column($parsed, 0);
        $isNumber = in_array('numeric', $names, true) || in_array('integer', $names, true);
        $parts = [];

        if (str_ends_with($column, '_rupees')) {
            $parts[] = 'Amount in rupees, e.g. 249 or 249.50';
        }

        foreach ($parsed as [$name, $args]) {
            $part = match ($name) {
                'integer' => 'Whole number',
                'numeric' => str_ends_with($column, '_rupees') ? null : 'Number',
                'in' => $this->allowed($args),
                'min' => $isNumber ? "at least {$args[0]}" : "at least {$args[0]} characters",
                'max' => $isNumber ? "at most {$args[0]}" : "up to {$args[0]} characters",
                'between' => "between {$args[0]} and {$args[1]}",
                'gt' => 'greater than '.$this->named($args[0]),
                'gte' => 'at least '.$this->named($args[0]),
                'after' => 'after '.$this->named($args[0]),
                'date_format' => 'Date-time as '.$this->humanDate($args[0]),
                'alpha_dash' => 'letters, numbers and hyphens only',
                'exists' => 'Must match an existing '.FieldLabel::for($args[1] ?? $column).' (depends on the data in this account)',
                default => null,
            };

            if ($part !== null) {
                $parts[] = $part;
            }
        }

        return implode('; ', $parts);
    }

    /** A limit is a number, or another column of the same file. */
    private function named(string $limit): string
    {
        return is_numeric($limit) ? $limit : FieldLabel::for($limit);
    }

    /** @param  list<string>  $values */
    private function allowed(array $values): string
    {
        $lower = array_values(array_unique(array_map('strtolower', $values)));

        if (array_diff($lower, self::YES_NO) === [] && array_diff(self::YES_NO, $lower) === []) {
            return 'yes or no (1/0 and true/false also accepted)';
        }

        return 'One of: '.implode(' | ', $lower);
    }

    /** "d/m/Y h:i A" → "dd/mm/yyyy hh:mm AM/PM". */
    private function humanDate(string $format): string
    {
        return strtr($format, ['d' => 'dd', 'm' => 'mm', 'Y' => 'yyyy', 'H' => 'HH', 'h' => 'hh', 'i' => 'mm', 'A' => 'AM/PM']);
    }

    /**
     * @param  array<int, mixed>|string  $rules
     * @return list<string> String rules only; closures and rule objects are skipped.
     */
    private function normalise(array|string $rules): array
    {
        $list = is_string($rules) ? explode('|', $rules) : $rules;

        return array_values(array_filter($list, 'is_string'));
    }

    /**
     * @param  list<string>  $rules
     * @return list<array{0: string, 1: list<string>}>
     */
    private function parsed(array $rules): array
    {
        return array_map(function (string $rule): array {
            [$name, $args] = array_pad(explode(':', $rule, 2), 2, '');

            return [strtolower($name), $name === 'regex' || $args === '' ? [] : explode(',', $args)];
        }, $rules);
    }
}
