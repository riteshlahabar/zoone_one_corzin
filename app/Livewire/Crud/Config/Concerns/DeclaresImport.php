<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config\Concerns;

use Closure;

/**
 * What a list screen says about its import: the columns a file must have, the
 * sample file and its notes, and the words on its button. Read by
 * WithCrudImport, the import window and ImportSampleWriter.
 */
trait DeclaresImport
{
    public bool $importable = false;

    /** @var list<string> Expected import header, in order. */
    public array $importColumns = [];

    /** @var list<string> Older file columns still read, but not in the sample or the instructions. */
    public array $optionalImportColumns = [];

    /**
     * Example rows for "Download sample", keyed by import column, or a closure
     * returning them when they read the account (run only on download).
     *
     * @var list<array<string, string>>|Closure
     */
    public array|Closure $importSample = [];

    /** @var array<string, string> Per-column hints for the sample's Notes sheet. */
    public array $importNotes = [];

    /** The import button's and window's own words, such as "Upload stock"; null for "Import". */
    public ?string $importLabel = null;

    /**
     * @param  list<string>  $columns
     * @param  list<string>  $optional  Read when the file has them, never asked for.
     */
    public function importable(array $columns, array $optional = []): self
    {
        $this->importable = true;
        $this->importColumns = $columns;
        $this->optionalImportColumns = $optional;

        return $this;
    }

    public function importLabel(string $label): self
    {
        $this->importLabel = $label;

        return $this;
    }

    /**
     * Example rows for the sample file, keyed by import column. The header
     * itself always comes from importable(), so it cannot drift.
     *
     * @param  array<string, string>|Closure(): list<array<string, string>>  ...$rows
     */
    public function importSample(array|Closure ...$rows): self
    {
        $this->importSample = count($rows) === 1 && $rows[0] instanceof Closure ? $rows[0] : array_values($rows);

        return $this;
    }

    public function hasImportSample(): bool
    {
        return $this->importSample instanceof Closure || $this->importSample !== [];
    }

    /** @return list<array<string, string>> */
    public function importSampleRows(): array
    {
        return $this->importSample instanceof Closure ? ($this->importSample)() : $this->importSample;
    }

    /** @param  array<string, string>  $notes  Column => hint for the sample's Notes sheet. */
    public function importNotes(array $notes): self
    {
        $this->importNotes = $notes;

        return $this;
    }
}
