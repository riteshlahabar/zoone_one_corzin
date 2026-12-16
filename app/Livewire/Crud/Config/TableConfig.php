<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

use Closure;

/**
 * Everything a list screen declares. A screen returns one of these and writes
 * no table markup of its own.
 */
final class TableConfig
{
    /** @var list<Column> */
    public array $columns = [];

    /** @var list<Filter> */
    public array $filters = [];

    /** @var list<RowAction> */
    public array $rowActions = [];

    /** @var list<BulkAction> Buttons acting on the rows the user ticked. */
    public array $bulkActions = [];

    /** A screen's own view under the bulk bar, for a bulk action that first asks for a value. */
    public ?string $bulkView = null;

    public string $sortColumn = 'id';

    public string $sortDirection = 'desc';

    public int $perPage = 15;

    public string $searchPlaceholder = 'Search…';

    public string $emptyMessage = 'Nothing here yet.';

    public ?string $createLabel = null;

    public ?string $createRoute = null;

    /** Base name for exported files; the extension and date are appended. */
    public ?string $exportName = null;

    /**
     * Livewire poll interval ("5s"), or null for a table that does not move on
     * its own. Shared hosting cannot hold a socket open, so a live queue polls.
     */
    public ?string $poll = null;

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

    private function __construct(public readonly string $title) {}

    public static function make(string $title): self
    {
        return new self($title);
    }

    /** @param  list<Column>  $columns */
    public function columns(array $columns): self
    {
        $this->columns = $columns;

        return $this;
    }

    /** @param  list<Filter>  $filters */
    public function filters(array $filters): self
    {
        $this->filters = $filters;

        return $this;
    }

    /** @param  list<RowAction>  $actions */
    public function rowActions(array $actions): self
    {
        $this->rowActions = $actions;

        return $this;
    }

    /** @param  list<BulkAction>  $actions */
    public function bulkActions(array $actions): self
    {
        $this->bulkActions = $actions;

        return $this;
    }

    public function bulkView(string $view): self
    {
        $this->bulkView = $view;

        return $this;
    }

    public function defaultSort(string $column, string $direction = 'asc'): self
    {
        $this->sortColumn = $column;
        $this->sortDirection = $direction === 'desc' ? 'desc' : 'asc';

        return $this;
    }

    public function perPage(int $perPage): self
    {
        $this->perPage = $perPage;

        return $this;
    }

    public function searchPlaceholder(string $placeholder): self
    {
        $this->searchPlaceholder = $placeholder;

        return $this;
    }

    public function emptyMessage(string $message): self
    {
        $this->emptyMessage = $message;

        return $this;
    }

    public function createButton(string $label, string $route): self
    {
        $this->createLabel = $label;
        $this->createRoute = $route;

        return $this;
    }

    /**
     * Refreshes itself every $interval. Only for a screen whose rows genuinely
     * change under the user — a poll on a settings list is wasted queries.
     */
    public function poll(string $interval = '5s'): self
    {
        $this->poll = $interval;

        return $this;
    }

    public function exportAs(string $name): self
    {
        $this->exportName = $name;

        return $this;
    }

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

    /** @return list<Column> */
    public function visibleColumns(): array
    {
        return $this->onScreen(null);
    }

    /** @return list<Column> The columns stacked inside another column's cell. */
    public function columnsUnder(string $key): array
    {
        return $this->onScreen($key);
    }

    /** @return list<Column> */
    private function onScreen(?string $under): array
    {
        return array_values(array_filter(
            $this->columns,
            fn (Column $c) => $c->visible && $c->listed && $c->under === $under,
        ));
    }

    /** @return list<Column> */
    public function exportColumns(): array
    {
        return array_values(array_filter(
            $this->columns,
            fn (Column $c) => $c->visible && $c->exportable,
        ));
    }

    /** @return list<Column> */
    public function searchableColumns(): array
    {
        return array_values(array_filter($this->columns, fn (Column $c) => $c->searchable));
    }

    public function findColumn(string $key): ?Column
    {
        foreach ($this->columns as $column) {
            if ($column->key === $key) {
                return $column;
            }
        }

        return null;
    }

    public function findFilter(string $key): ?Filter
    {
        foreach ($this->filters as $filter) {
            if ($filter->key === $key) {
                return $filter;
            }
        }

        return null;
    }

    public function hasAction(string $key): bool
    {
        foreach ($this->rowActions as $action) {
            if ($action->key === $key) {
                return true;
            }
        }

        return false;
    }

    public function hasBulkAction(string $key): bool
    {
        foreach ($this->bulkActions as $action) {
            if ($action->key === $key) {
                return true;
            }
        }

        return false;
    }
}
