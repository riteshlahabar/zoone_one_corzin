<?php

declare(strict_types=1);

namespace App\Livewire\Crud;

use App\Support\CsvCell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rows of text written as a CSV, XLSX or XLS file that is meant to come back
 * through an import: an import's error file, or a file to edit and upload.
 * The first row is the header, in bold on a sheet. Nothing in a cell can run
 * as a formula, and a sheet keeps every cell as text, so a re-upload reads
 * back exactly what was written.
 */
final class TextSheet
{
    private const MIMES = [
        'csv' => 'text/csv; charset=UTF-8',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'xls' => 'application/vnd.ms-excel',
    ];

    /** @param  list<list<string>>  $rows */
    public function write(string $path, array $rows, string $format, string $title): void
    {
        $format === 'csv' ? $this->writeCsv($path, $rows) : $this->writeSheet($path, $rows, $format, $title);
    }

    /** @param  list<list<string>>  $rows */
    public function download(array $rows, string $format, string $filename, string $title): StreamedResponse
    {
        return response()->streamDownload(
            fn () => $this->write('php://output', $rows, $format, $title),
            $filename,
            ['Content-Type' => self::MIMES[$format]],
        );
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

    /** @param  list<list<string>>  $rows */
    private function writeSheet(string $path, array $rows, string $format, string $title): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($title, 0, 31));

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
