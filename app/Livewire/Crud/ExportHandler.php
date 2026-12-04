<?php

declare(strict_types=1);

namespace App\Livewire\Crud;

use App\Livewire\Crud\Config\TableConfig;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports the current filtered query in CSV, XLSX or XLS. Cells are rendered by
 * the same Column::display() the table uses, so a file can never disagree with
 * the screen. Rows are chunked, since shared hosting has little memory.
 */
final class ExportHandler
{
    private const CHUNK = 500;

    public const FORMATS = ['csv', 'xlsx', 'xls'];

    public function download(Builder $query, TableConfig $config, string $format): StreamedResponse
    {
        $format = strtolower($format);

        if (! in_array($format, self::FORMATS, true)) {
            throw new InvalidArgumentException("Unsupported export format: {$format}");
        }

        $filename = $this->filename($config, $format);

        return $format === 'csv'
            ? $this->streamCsv($query, $config, $filename)
            : $this->streamSpreadsheet($query, $config, $filename, $format);
    }

    private function streamCsv(Builder $query, TableConfig $config, string $filename): StreamedResponse
    {
        $columns = $config->exportColumns();

        return response()->streamDownload(function () use ($query, $columns): void {
            $handle = fopen('php://output', 'wb');

            // BOM, so Excel on Windows reads rupee signs and Indian names correctly.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map(fn ($c) => $c->label, $columns));

            $query->chunk(self::CHUNK, function ($rows) use ($handle, $columns): void {
                foreach ($rows as $row) {
                    fputcsv($handle, $this->rowValues($row, $columns));
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function streamSpreadsheet(
        Builder $query,
        TableConfig $config,
        string $filename,
        string $format,
    ): StreamedResponse {
        $columns = $config->exportColumns();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($this->sheetTitle($config));

        $sheet->fromArray(array_map(fn ($c) => $c->label, $columns), null, 'A1');
        $sheet->getStyle('A1:'.$this->lastColumn($columns).'1')->getFont()->setBold(true);

        $line = 2;

        $query->chunk(self::CHUNK, function ($rows) use ($sheet, $columns, &$line): void {
            foreach ($rows as $row) {
                $sheet->fromArray($this->rowValues($row, $columns), null, 'A'.$line);
                $line++;
            }
        });

        foreach (range(1, count($columns)) as $index) {
            $sheet->getColumnDimensionByColumn($index)->setAutoSize(true);
        }

        $writer = $format === 'xlsx' ? new Xlsx($spreadsheet) : new Xls($spreadsheet);

        return response()->streamDownload(function () use ($writer, $spreadsheet): void {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, ['Content-Type' => $this->mime($format)]);
    }

    /**
     * @param  list<\App\Livewire\Crud\Config\Column>  $columns
     * @return list<string>
     */
    private function rowValues(Model $row, array $columns): array
    {
        return array_map(fn ($column) => $column->display($row), $columns);
    }

    /** @param  list<\App\Livewire\Crud\Config\Column>  $columns */
    private function lastColumn(array $columns): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($columns)));
    }

    private function filename(TableConfig $config, string $format): string
    {
        $base = $config->exportName ?? str($config->title)->slug()->value();
        $stamp = IstDate::now()->format('d-m-Y-Hi');

        return "{$base}-{$stamp}.{$format}";
    }

    /** Excel sheet titles are capped at 31 characters. */
    private function sheetTitle(TableConfig $config): string
    {
        return mb_substr($config->title, 0, 31);
    }

    private function mime(string $format): string
    {
        return $format === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'application/vnd.ms-excel';
    }
}
