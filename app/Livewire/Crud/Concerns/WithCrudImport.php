<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Concerns;

use App\Livewire\Concerns\WithGuardedUploads;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Livewire\Crud\Import\ImportResult;
use App\Livewire\Crud\Import\ImportSampleWriter;
use App\Livewire\Crud\Import\ImportSheet;
use App\Livewire\Crud\ImportHandler;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Import for a list screen, built once here. The screen supplies only its rules
 * and how to write a row; the parse, per-field validation, transaction and
 * failed-row report are shared. Every row is written or none is; a screen
 * whose rows stand alone may use WithRowByRowImport instead.
 */
trait WithCrudImport
{
    use WithGuardedUploads;

    private const IMPORT_MAX_KILOBYTES = 5120;

    public $importFile = null;

    public bool $showImport = false;

    /** @var list<array{line: int, field: string, message: string, values?: array<string, mixed>}> values: whole-file mode only */
    public array $importErrors = [];

    public ?string $importSummary = null;

    /** Why the whole file was refused, shown inside the open import window. */
    #[Locked]
    public ?string $importFailure = null;

    /** @return array<string, mixed> Rules keyed by the import column name. */
    abstract protected function importRules(): array;

    /**
     * Writes the validated rows. Already inside a transaction.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return int rows written
     */
    abstract protected function persistImportRows(array $rows): int;

    /** @return array<string, string> */
    protected function importMessages(): array
    {
        return [];
    }

    protected function uploadLimits(): array
    {
        return ['importFile' => self::IMPORT_MAX_KILOBYTES];
    }

    public function openImport(): void
    {
        $this->reset(['importErrors', 'importSummary', 'importFailure', 'importFile', 'failedUploads']);
        $this->showImport = true;
    }

    public function closeImport(): void
    {
        $this->showImport = false;
    }

    /** Another file: the last refusal was not about this one. */
    public function updatedImportFile(): void
    {
        $this->importFailure = null;
    }

    public function import(): void
    {
        $this->notice = null;
        $this->importFailure = null;
        $this->runImport();
        $this->showFlashOnTable();
    }

    private function runImport(): void
    {
        $this->validate(
            ['importFile' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:'.self::IMPORT_MAX_KILOBYTES]],
            [
                'importFile.required' => 'Choose a CSV, XLSX or XLS file to import.',
                'importFile.mimes' => 'Only CSV, XLSX and XLS files can be imported.',
                'importFile.max' => 'The file must be 5 MB or smaller.',
            ],
        );

        $config = $this->tableConfig();

        try {
            $sheet = app(ImportHandler::class)->read($this->importFile, $config->importColumns, $config->optionalImportColumns);
        } catch (Throwable $e) {
            $this->refuseUnreadable($e);

            return;
        }

        $this->writeImport($sheet);
    }

    /** Every row or none. WithRowByRowImport replaces this for a screen whose rows stand alone. */
    protected function writeImport(ImportSheet $sheet): void
    {
        try {
            $result = app(ImportHandler::class)->validateRows($sheet->values(), $this->importRules(), $this->importMessages());
        } catch (Throwable $e) {
            $this->refuseUnreadable($e);

            return;
        }

        $this->importErrors = $result->errors;

        if ($result->hasErrors()) {
            // Nothing is written when any row fails, so a half-import is impossible.
            $this->importSummary = sprintf(
                '%d of %d rows failed. Nothing was imported — download the report, fix those rows and upload again.',
                $result->failedLineCount(),
                $result->totalRows,
            );

            return;
        }

        try {
            $written = DB::transaction(fn (): int => $this->persistImportRows($result->validRows));
        } catch (Throwable $e) {
            report($e);
            $this->refuseImport('The import failed and nothing was saved: '.ImportRefusal::message($e));

            return;
        }

        $this->finishImport($written);
    }

    /** Every row was written: the window closes and the list says how many. */
    private function finishImport(int $written): void
    {
        $this->showImport = false;
        $this->reset(['importFile', 'importErrors', 'importSummary']);
        $this->resetPage();

        session()->flash('success', $this->importedMessage($written));
    }

    /** A file that cannot be read as one. A wrong file is the user's to fix; only a surprise is logged. */
    private function refuseUnreadable(Throwable $e): void
    {
        if (! ImportRefusal::isOurs($e)) {
            report($e);
        }

        $this->refuseImport(ImportRefusal::message($e));
    }

    /** What the list says after an import. A screen overrides it to add what happens next. */
    protected function importedMessage(int $written): string
    {
        return "{$written} ".str('row')->plural($written).' imported.';
    }

    /** Said inside the window, which stays open: a notice on the page would sit behind it. */
    private function refuseImport(string $message): void
    {
        $this->reset(['importErrors', 'importSummary']);
        $this->importFailure = $message;
        $this->dispatch('import-refused');
    }

    /**
     * The "Download sample" file. A Livewire action like import() itself, so
     * the same panel gate (persistent middleware) authorizes both.
     */
    public function downloadImportSample(): ?StreamedResponse
    {
        $config = $this->tableConfig();

        if (! $config->importable || ! $config->hasImportSample()) {
            return null;
        }

        return app(ImportSampleWriter::class)->download($config, $this->importRules());
    }

    public function downloadImportErrors(): ?StreamedResponse
    {
        if ($this->importErrors === []) {
            return null;
        }

        $config = $this->tableConfig();

        return app(ImportHandler::class)->errorReport(
            new ImportResult([], $this->importErrors, count($this->importErrors)),
            $config->exportName ?? 'import',
        );
    }
}
