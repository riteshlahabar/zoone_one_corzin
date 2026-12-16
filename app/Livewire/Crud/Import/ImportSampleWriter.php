<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Import;

use App\Livewire\Crud\Config\TableConfig;
use App\Support\FieldLabel;
use LogicException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The "Download sample" file of an import screen: the import headings in words
 * (TableConfig::importColumns through FieldLabel, which the importer accepts),
 * the screen's example rows, and a Notes sheet built from the import rules.
 * Every cell is written as plain text, so nothing in it can run as a formula.
 */
final class ImportSampleWriter
{
    private const REQUIRED_FILL = 'FFF8D7DA';

    public function __construct(private readonly ImportRuleDescriber $describer) {}

    /** @param  array<string, mixed>  $rules  The screen's importRules(). */
    public function download(TableConfig $config, array $rules): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $this->writeData($spreadsheet->getActiveSheet(), $config, $rules);
        $this->writeNotes($spreadsheet->createSheet(), $config, $rules);
        // The importer reads the active sheet, so the data sheet must be it.
        $spreadsheet->setActiveSheetIndex(0);

        $base = $config->exportName ?? str($config->title)->slug()->value();

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, "{$base}-import-sample.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * The sample rows laid out in header order. A key that is not an import
     * column is a mistake in the screen's config, so it fails loudly.
     *
     * @return list<list<string>>
     */
    public function rows(TableConfig $config): array
    {
        $columns = $config->importColumns;

        return array_map(function (array $row) use ($columns, $config): array {
            $unknown = array_diff(array_keys($row), $columns);

            if ($unknown !== []) {
                throw new LogicException("{$config->title} sample names unknown import columns: ".implode(', ', $unknown));
            }

            return array_map(fn (string $c): string => (string) ($row[$c] ?? ''), $columns);
        }, $config->importSampleRows());
    }

    /** Leading = + - @ would make Excel read a cell as a formula. */
    public static function safe(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }

    /** @param  array<string, mixed>  $rules */
    private function writeData(Worksheet $sheet, TableConfig $config, array $rules): void
    {
        $sheet->setTitle('Import');
        $this->writeRow($sheet, 1, array_values(FieldLabel::map($config->importColumns)));

        foreach ($this->rows($config) as $index => $row) {
            $this->writeRow($sheet, $index + 2, $row);
        }

        foreach ($config->importColumns as $index => $column) {
            $cell = Coordinate::stringFromColumnIndex($index + 1).'1';
            $sheet->getStyle($cell)->getFont()->setBold(true);

            if ($this->describer->isRequired($rules[$column] ?? [])) {
                $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB(self::REQUIRED_FILL);
            }

            $sheet->getColumnDimensionByColumn($index + 1)->setAutoSize(true);
        }
    }

    /** @param  array<string, mixed>  $rules */
    private function writeNotes(Worksheet $sheet, TableConfig $config, array $rules): void
    {
        $sheet->setTitle('Notes');
        $this->writeRow($sheet, 1, ['Shaded headers on the Import sheet are required. Keep row 1 as it is; replace rows 2-3 with your data.']);
        $this->writeRow($sheet, 3, ['Column', 'Required', 'Format / allowed values', 'Notes']);
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getStyle('A3:D3')->getFont()->setBold(true);

        foreach ($config->importColumns as $index => $column) {
            $columnRules = $rules[$column] ?? [];

            $this->writeRow($sheet, $index + 4, [
                FieldLabel::for($column),
                $this->describer->presence($columnRules),
                $this->describer->format($column, $columnRules),
                $config->importNotes[$column] ?? '',
            ]);
        }

        foreach (range(1, 4) as $index) {
            $sheet->getColumnDimensionByColumn($index)->setAutoSize(true);
        }
    }

    /** @param  list<string>  $values */
    private function writeRow(Worksheet $sheet, int $line, array $values): void
    {
        foreach ($values as $index => $value) {
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($index + 1).$line,
                self::safe($value),
                DataType::TYPE_STRING,
            );
        }
    }
}
