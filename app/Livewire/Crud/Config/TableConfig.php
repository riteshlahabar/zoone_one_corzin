<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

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

    public string $sortColumn = 'id';

    public string $sortDirection = 'desc';

    public int $perPage = 15;

    public string $searchPlaceholder = 'Search…';

    public string $emptyMessage = 'Nothing here yet.';

    public ?string $createLabel = null;

    public ?string $createRoute = null;

    /** Base name for exported files; the extension and date are appended. */
    public ?string $exportName = null;

    public bool $importable = false;

    /** @var list<string> Expected import header, in order. */
    public array $importColumns = [];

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

    public function exportAs(string $name): self
    {
        $this->exportName = $name;

        return $this;
    }

    /** @param  list<string>  $columns */
    public function importable(array $columns): self
    {
        $this->importable = true;
        $this->importColumns = $columns;

        return $this;
    }

    /** @return list<Column> */
    public function visibleColumns(): array
    {
        return array_values(array_filter($this->columns, fn (Column $c) => $c->visible));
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
}
