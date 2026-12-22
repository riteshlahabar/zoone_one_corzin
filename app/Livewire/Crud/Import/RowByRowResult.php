<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Import;

/**
 * What a row-by-row import did: how many rows it saved, and each row it did
 * not, with its cells as uploaded and every reason.
 */
final class RowByRowResult
{
    /**
     * @param  list<array{line: int, cells: list<string>, errors: list<array{field: string, message: string}>}>  $failed
     */
    public function __construct(
        public readonly int $saved,
        public readonly array $failed,
    ) {}

    public function failedCount(): int
    {
        return count($this->failed);
    }
}
