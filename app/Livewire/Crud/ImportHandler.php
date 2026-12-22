<?php

declare(strict_types=1);

namespace App\Livewire\Crud;

use App\Livewire\Crud\Import\ImportDates;
use App\Livewire\Crud\Import\ImportResult;
use App\Livewire\Crud\Import\ImportSheet;
use App\Support\FieldLabel;
use App\Support\IstDate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reads CSV, XLSX or XLS into rows keyed by the expected column names, then
 * validates each row field by field. Nothing is written here: the screen writes
 * the whole file in one transaction, or (WithRowByRowImport) each good row alone.
 */
final class ImportHandler
{
    public const EXTENSIONS = ['csv', 'xlsx', 'xls'];

    private const MAX_ROWS = 5000;

    /**
     * @param  list<string>  $expectedColumns  Header names, in order.
     * @param  list<string>  $optionalColumns  Read only when the file has them.
     */
    public function read(UploadedFile $file, array $expectedColumns, array $optionalColumns = []): ImportSheet
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, self::EXTENSIONS, true)) {
            throw new RuntimeException('Upload a CSV, XLSX or XLS file.');
        }

        $raw = $extension === 'csv'
            ? $this->readCsv($file->getRealPath())
            : $this->readSpreadsheet($file->getRealPath());

        if ($raw === []) {
            throw new RuntimeException('That file has no rows.');
        }

        return $this->mapToColumns($raw, $expectedColumns, $optionalColumns);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages  Field-specific messages, as the rules demand.
     */
    public function validateRows(array $rows, array $rules, array $messages = []): ImportResult
    {
        $valid = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            // +2: the header is line 1, and spreadsheet users count from 1.
            $line = $index + 2;
            [$validated, $failures] = $this->validateRow($row, $rules, $messages);

            if ($validated === null) {
                foreach ($failures as $failure) {
                    $errors[] = ['line' => $line, ...$failure, 'values' => $row];
                }

                continue;
            }

            $valid[] = $validated;
        }

        return new ImportResult($valid, $errors, count($rows));
    }

    /**
     * One row against the rules: its validated values, or null and each
     * field's messages.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @return array{0: array<string, mixed>|null, 1: list<array{field: string, message: string}>}
     */
    public function validateRow(array $row, array $rules, array $messages = []): array
    {
        $validator = Validator::make(ImportDates::inRuleFormat($row, $rules), $rules, $messages);

        if (! $validator->fails()) {
            return [$validator->validated(), []];
        }

        $failures = [];

        foreach ($validator->errors()->messages() as $field => $fieldMessages) {
            foreach ($fieldMessages as $message) {
                $failures[] = ['field' => $field, 'message' => $message];
            }
        }

        return [null, $failures];
    }

    /** The failed rows plus a why column, so the user can fix and re-upload. */
    public function errorReport(ImportResult $result, string $baseName): StreamedResponse
    {
        // Dashes, not the display format: a filename cannot hold a slash.
        $stamp = IstDate::now()->format('d-m-Y-Hi');
        $filename = "{$baseName}-import-errors-{$stamp}.csv";

        return response()->streamDownload(function () use ($result): void {
            $handle = fopen('php://output', 'wb');
            fwrite($handle, "\xEF\xBB\xBF");

            $headerWritten = false;

            foreach ($result->errors as $error) {
                if (! $headerWritten) {
                    fputcsv($handle, [...array_values(FieldLabel::map(array_keys($error['values']))), 'Row', 'Field', 'Why it failed']);
                    $headerWritten = true;
                }

                fputcsv($handle, [
                    ...array_values($error['values']),
                    $error['line'],
                    FieldLabel::for($error['field']),
                    $error['message'],
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return list<list<string>> */
    private function readCsv(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('That file could not be opened.');
        }

        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_map(fn ($v) => is_string($v) ? trim($v) : (string) $v, $row);

            if (count($rows) > self::MAX_ROWS + 1) {
                fclose($handle);
                throw new RuntimeException('Import is limited to '.self::MAX_ROWS.' rows per file.');
            }
        }

        fclose($handle);

        // Strip a UTF-8 BOM left by Excel on the first header cell.
        if (isset($rows[0][0])) {
            $rows[0][0] = preg_replace('/^\x{FEFF}/u', '', $rows[0][0]);
        }

        return $rows;
    }

    /** @return list<list<string>> */
    private function readSpreadsheet(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        $sheet = $reader->load($path)->getActiveSheet();
        $rows = [];

        foreach ($sheet->toArray(null, true, false, false) as $row) {
            $rows[] = array_map(fn ($v) => is_string($v) ? trim($v) : (string) ($v ?? ''), $row);

            if (count($rows) > self::MAX_ROWS + 1) {
                throw new RuntimeException('Import is limited to '.self::MAX_ROWS.' rows per file.');
            }
        }

        return $rows;
    }

    /**
     * Matches the file's header to the expected columns case-insensitively, by
     * key or by the heading the sample shows: "business_type", "Business type",
     * "price_rupees" and "Price (₹)" all land on their own key.
     *
     * @param  list<list<string>>  $raw
     * @param  list<string>  $expectedColumns
     * @param  list<string>  $optionalColumns
     */
    private function mapToColumns(array $raw, array $expectedColumns, array $optionalColumns): ImportSheet
    {
        $headings = array_map(fn ($h): string => (string) $h, array_shift($raw));
        $header = array_map(fn (string $h): string => $this->normalise($h), $headings);
        $positions = [];

        foreach ([...$expectedColumns, ...$optionalColumns] as $column) {
            $position = $this->positionOf($column, $header);

            if ($position === false && in_array($column, $optionalColumns, true)) {
                continue;
            }

            if ($position === false) {
                throw new RuntimeException('The file is missing a "'.FieldLabel::for($column).'" column.');
            }

            $positions[$column] = $position;
        }

        $rows = [];

        foreach ($raw as $index => $line) {
            if (array_filter($line, fn ($v) => trim((string) $v) !== '') === []) {
                continue;
            }

            $row = [];

            foreach ($positions as $column => $position) {
                $row[$column] = trim((string) ($line[$position] ?? ''));
            }

            // +2: the header is line 1, and spreadsheet users count from 1.
            $rows[] = ['line' => $index + 2, 'cells' => array_map(fn ($v): string => (string) $v, $line), 'values' => $row];
        }

        // A file made from this one heads each column the import reads in words.
        foreach ($positions as $column => $position) {
            $headings[$position] = FieldLabel::for($column);
        }

        return new ImportSheet($headings, $rows);
    }

    /** @param  list<string>  $header */
    private function positionOf(string $column, array $header): int|false
    {
        $position = array_search($this->normalise($column), $header, true);

        return $position === false
            ? array_search($this->normalise(FieldLabel::for($column)), $header, true)
            : $position;
    }

    private function normalise(string $value): string
    {
        return trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', $value) ?? ''), '_');
    }
}
