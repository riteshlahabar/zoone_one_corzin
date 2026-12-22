<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Import;

use App\Livewire\Crud\ImportHandler;
use App\Support\FieldLabel;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Saves each good row of a file on its own, so one bad row no longer costs the
 * rest. A row is refused by the import rules, by repeating a value an earlier
 * row of the file already gave a one-per-file column, or by its save throwing;
 * that row's own transaction then rolls back and the next row goes on.
 */
final class RowByRowImport
{
    public function __construct(private readonly ImportHandler $handler) {}

    /**
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @param  list<string>  $uniqueColumns  Each value may appear once per file; blanks are not counted.
     * @param  Closure(array<string, mixed>): mixed  $save  Writes one validated row; throws to refuse it.
     */
    public function run(ImportSheet $sheet, array $rules, array $messages, array $uniqueColumns, Closure $save): RowByRowResult
    {
        $saved = 0;
        $failed = [];
        $firstLines = [];

        foreach ($sheet->rows as $row) {
            [$validated, $errors] = $this->handler->validateRow($row['values'], $rules, $messages);
            $errors = [...$errors, ...$this->repeats($row, $uniqueColumns, $firstLines)];

            if ($errors === [] && $validated !== null) {
                $refusal = $this->save($save, $validated);

                if ($refusal === null) {
                    $saved++;

                    continue;
                }

                $errors = [$refusal];
            }

            $failed[] = ['line' => $row['line'], 'cells' => $row['cells'], 'errors' => $errors];
        }

        return new RowByRowResult($saved, $failed);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{field: string, message: string}|null Why the save refused the row.
     */
    private function save(Closure $save, array $row): ?array
    {
        try {
            DB::transaction(fn () => $save($row));

            return null;
        } catch (Throwable $e) {
            // A refusal is the user's to fix; only a surprise is logged.
            if (! ImportRefusal::isOurs($e)) {
                report($e);
            }

            return ['field' => '', 'message' => ImportRefusal::message($e)];
        }
    }

    /**
     * The first row with a value keeps it, valid or not; every later row
     * repeating it is refused and names that row.
     *
     * @param  array{line: int, values: array<string, string>}  $row
     * @param  list<string>  $columns
     * @param  array<string, array<string, int>>  $firstLines  column => lowercased value => line
     * @return list<array{field: string, message: string}>
     */
    private function repeats(array $row, array $columns, array &$firstLines): array
    {
        $errors = [];

        foreach ($columns as $column) {
            $value = mb_strtolower(trim((string) ($row['values'][$column] ?? '')));

            if ($value === '') {
                continue;
            }

            if (isset($firstLines[$column][$value])) {
                $label = FieldLabel::midSentence(FieldLabel::for($column));
                $errors[] = ['field' => $column, 'message' => "Row {$firstLines[$column][$value]} of this file already uses this {$label}. Each row needs its own {$label}."];

                continue;
            }

            $firstLines[$column][$value] = $row['line'];
        }

        return $errors;
    }
}
