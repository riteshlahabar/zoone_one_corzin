<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Concerns;

use App\Livewire\Crud\Import\ImportErrorFile;
use App\Livewire\Crud\Import\ImportSheet;
use App\Livewire\Crud\Import\RowByRowImport;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Import for a list whose rows stand alone, such as a seller's own catalog:
 * each good row is saved, each bad one is skipped, and the user downloads an
 * error file of the skipped rows, fixes it and uploads it again. Opt-in; every
 * other list keeps WithCrudImport's every-row-or-none rule.
 *
 * The upload checks and a file that cannot be read (or lacks a column) are
 * WithCrudImport's, unchanged. persistImportRows() is handed one row at a
 * time, inside that row's own transaction; throwing refuses only that row.
 */
trait WithRowByRowImport
{
    use WithCrudImport;

    /** How many failed rows the window lists; the error file has them all. */
    private const SHOWN_FAILED_ROWS = 50;

    /** The last import's error file: a name inside importErrorFolder(). */
    #[Locked]
    public ?string $importErrorFile = null;

    /** This screen's folder for error files on the private disk, named for whoever may download them. */
    abstract protected function importErrorFolder(): string;

    /** @return list<string> Columns a file may give each value only once. */
    protected function importUniqueColumns(): array
    {
        return [];
    }

    /** "12 saved, 3 not saved." A screen overrides it to add what happens next. */
    protected function partlyImportedMessage(int $saved, int $failed): string
    {
        return "{$saved} saved, {$failed} not saved.";
    }

    protected function writeImport(ImportSheet $sheet): void
    {
        try {
            $result = app(RowByRowImport::class)->run(
                $sheet,
                $this->importRules(),
                $this->importMessages(),
                $this->importUniqueColumns(),
                fn (array $row): int => $this->persistImportRows([$row]),
            );

            if ($result->failed === []) {
                $this->finishImport($result->saved);

                return;
            }

            $this->importErrorFile = app(ImportErrorFile::class)->save(
                $this->importErrorFolder(),
                $sheet->header,
                $result->failed,
                strtolower($this->importFile->getClientOriginalExtension()),
            );
        } catch (Throwable $e) {
            $this->refuseUnreadable($e);

            return;
        }

        $this->importErrors = $this->shownErrors($result->failed);
        $this->importSummary = $this->partlyImportedMessage($result->saved, $result->failedCount());
        // Used up: pressing Import again must not save its good rows twice.
        $this->reset('importFile');

        if ($result->saved > 0) {
            $this->resetPage();
        }
    }

    /** The error file, only from this screen's own folder. */
    public function downloadImportErrors(): ?StreamedResponse
    {
        if ($this->importErrorFile === null) {
            return null;
        }

        $download = app(ImportErrorFile::class)->download(
            $this->importErrorFolder(),
            $this->importErrorFile,
            $this->tableConfig()->exportName ?? 'import',
        );

        if ($download === null) {
            $this->importFailure = 'That error file is no longer kept. Import your file again to get a new one.';
        }

        return $download;
    }

    /**
     * @param  list<array{line: int, cells: list<string>, errors: list<array{field: string, message: string}>}>  $failed
     * @return list<array{line: int, field: string, message: string}>
     */
    private function shownErrors(array $failed): array
    {
        $shown = [];

        foreach (array_slice($failed, 0, self::SHOWN_FAILED_ROWS) as $row) {
            foreach ($row['errors'] as $error) {
                $shown[] = ['line' => $row['line'], ...$error];
            }
        }

        return $shown;
    }
}
