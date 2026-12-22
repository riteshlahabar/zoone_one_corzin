<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Import;

use App\Support\CsvCell;
use App\Support\FieldLabel;
use App\Support\IstDate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The error file of a row-by-row import: the uploaded file's own columns and
 * the rows that were not saved, plus "Row" and "Error", in the format that was
 * uploaded. The user fixes the rows and uploads the same file again; the
 * import reads only its own columns, so the two extra ones are ignored.
 *
 * Kept on the private disk, in the folder of whoever may download it, under
 * a random name, and deleted after a day (import-errors:prune).
 */
final class ImportErrorFile
{
    public const ROOT = 'import-errors';

    private const DISK = 'local';

    private const NAME = '/^[A-Za-z0-9]{40}\.(csv|xlsx|xls)$/';

    /** An earlier error file's own extra columns, dropped so a re-upload does not stack them. */
    private const ADDED = ['row', 'error'];

    /**
     * @param  list<string>  $header
     * @param  list<array{line: int, cells: list<string>, errors: list<array{field: string, message: string}>}>  $failed
     * @return string The file's name inside $folder.
     */
    public function save(string $folder, array $header, array $failed, string $format): string
    {
        $name = Str::random(40).'.'.$format;
        $path = self::ROOT."/{$folder}/{$name}";
        $disk = Storage::disk(self::DISK);
        $disk->makeDirectory(self::ROOT."/{$folder}");

        $rows = $this->rows($header, $failed);

        $format === 'csv'
            ? $this->writeCsv($disk->path($path), $rows)
            : $this->writeSheet($disk->path($path), $rows, $format);

        return $name;
    }

    /** Only a name this class made, and only from the folder the caller owns. */
    public function download(string $folder, ?string $name, string $baseName): ?StreamedResponse
    {
        if ($name === null || preg_match(self::NAME, $name) !== 1) {
            return null;
        }

        $path = self::ROOT."/{$folder}/{$name}";
        $disk = Storage::disk(self::DISK);

        if (! $disk->exists($path)) {
            return null;
        }

        // Dashes, not the display format: a filename cannot hold a slash.
        $stamp = IstDate::now()->format('d-m-Y-Hi');

        return $disk->download($path, "{$baseName}-import-errors-{$stamp}.".pathinfo($name, PATHINFO_EXTENSION));
    }

    /** Deletes every error file older than a day; returns how many. */
    public function prune(): int
    {
        $disk = Storage::disk(self::DISK);
        $cutoff = now()->subDay()->getTimestamp();
        $old = array_values(array_filter(
            $disk->allFiles(self::ROOT),
            fn (string $path): bool => $disk->lastModified($path) < $cutoff,
        ));

        $disk->delete($old);

        return count($old);
    }

    /**
     * @param  list<string>  $header
     * @param  list<array{line: int, cells: list<string>, errors: list<array{field: string, message: string}>}>  $failed
     * @return list<list<string>>
     */
    private function rows(array $header, array $failed): array
    {
        $keep = array_keys(array_filter($header, fn (string $h): bool => ! in_array(strtolower(trim($h)), self::ADDED, true)));
        $pick = fn (array $cells): array => array_map(fn (int $i): string => (string) ($cells[$i] ?? ''), $keep);
        $rows = [[...$pick($header), 'Row', 'Error']];

        foreach ($failed as $row) {
            $rows[] = [...$pick($row['cells']), (string) $row['line'], $this->reason($row['errors'])];
        }

        return $rows;
    }

    /** @param  list<array{field: string, message: string}>  $errors */
    private function reason(array $errors): string
    {
        return implode(' | ', array_map(
            fn (array $e): string => $e['field'] === '' ? $e['message'] : FieldLabel::for($e['field']).': '.$e['message'],
            $errors,
        ));
    }

    /** @param  list<list<string>>  $rows */
    private function writeCsv(string $path, array $rows): void
    {
        $handle = fopen($path, 'wb');
        // BOM, so Excel on Windows reads rupee signs and Indian names correctly.
        fwrite($handle, "\xEF\xBB\xBF");

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn (string $cell): string => CsvCell::safe($cell), $row));
        }

        fclose($handle);
    }

    /**
     * Every cell is written as text, so nothing in it can run as a formula
     * and a re-upload reads back exactly what was typed.
     *
     * @param  list<list<string>>  $rows
     */
    private function writeSheet(string $path, array $rows, string $format): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Errors');

        foreach ($rows as $index => $row) {
            foreach ($row as $column => $value) {
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($column + 1).($index + 1), $value, DataType::TYPE_STRING);
            }
        }

        $width = count($rows[0]);
        $sheet->getStyle('A1:'.Coordinate::stringFromColumnIndex($width).'1')->getFont()->setBold(true);

        foreach (range(1, $width) as $column) {
            $sheet->getColumnDimensionByColumn($column)->setAutoSize(true);
        }

        ($format === 'xlsx' ? new Xlsx($spreadsheet) : new Xls($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
    }
}
