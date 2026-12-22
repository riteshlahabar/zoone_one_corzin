<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Import;

/**
 * An uploaded import file as read: its header, and each non-blank row with the
 * line it sits on, its cells as they were typed and its values by import
 * column. The cells and header are what an error file gives back.
 */
final class ImportSheet
{
    /**
     * @param  list<string>  $header  The file's own headings; an import column's reads in words.
     * @param  list<array{line: int, cells: list<string>, values: array<string, string>}>  $rows
     */
    public function __construct(
        public readonly array $header,
        public readonly array $rows,
    ) {}

    /** @return list<array<string, string>> Each row's values, keyed by import column. */
    public function values(): array
    {
        return array_column($this->rows, 'values');
    }
}
