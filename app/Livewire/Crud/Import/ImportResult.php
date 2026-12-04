<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Import;

/**
 * Outcome of validating an uploaded file: the rows safe to write, and a
 * per-row, per-field account of everything that failed.
 */
final class ImportResult
{
    /**
     * @param  list<array<string, mixed>>  $validRows
     * @param  list<array{line: int, field: string, message: string, values: array<string, mixed>}>  $errors
     */
    public function __construct(
        public readonly array $validRows = [],
        public readonly array $errors = [],
        public readonly int $totalRows = 0,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function validCount(): int
    {
        return count($this->validRows);
    }

    public function failedLineCount(): int
    {
        return count(array_unique(array_column($this->errors, 'line')));
    }

    /** One readable line per failure, for the on-screen summary. */
    public function summary(int $limit = 10): array
    {
        return array_map(
            fn (array $e) => "Row {$e['line']} — {$e['field']}: {$e['message']}",
            array_slice($this->errors, 0, $limit),
        );
    }
}
