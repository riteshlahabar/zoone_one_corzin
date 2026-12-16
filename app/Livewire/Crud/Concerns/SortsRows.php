<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Concerns;

use App\Livewire\Crud\Config\TableConfig;
use Illuminate\Database\Eloquent\Builder;

/**
 * The order of a list. A column is sorted on only when the screen's own
 * TableConfig marks it sortable, so nothing from the browser reaches ORDER BY.
 */
trait SortsRows
{
    /** Toggles direction on the active column, otherwise sorts the new one ascending. */
    public function sortBy(string $columnKey): void
    {
        $column = $this->tableConfig()->findColumn($columnKey);

        if ($column === null || ! $column->sortable) {
            return;
        }

        if ($this->sortColumn === $columnKey) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $columnKey;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    /**
     * A repository query may arrive with an order of its own. That is dropped
     * here: the chosen column decides, and TableConfig::defaultSort() until one
     * is chosen. The key ends every order, so equal values keep their page.
     */
    protected function sortRows(Builder $query, TableConfig $config): void
    {
        $query->reorder();
        $this->applySort($query, $config);
        $query->orderByDesc($query->getModel()->getQualifiedKeyName());
    }

    protected function applySort(Builder $query, TableConfig $config): void
    {
        $column = $config->findColumn($this->sortColumn);

        if ($column === null || ! $column->sortable) {
            $query->orderBy($this->storedColumn($query, $config->sortColumn), $config->sortDirection);

            return;
        }

        $direction = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $target = $column->databaseColumn();

        // A dotted sort key is not a column; the screen exposes it via sortColumn().
        $query->orderBy($this->storedColumn($query, str_contains($target, '.') ? $config->sortColumn : $target), $direction);
    }

    /** A paise attribute sorts by the DECIMAL rupee column it is stored in (StoresRupees). */
    private function storedColumn(Builder $query, string $column): string
    {
        $model = $query->getModel();

        return method_exists($model, 'rupeeColumn') ? ($model::rupeeColumn($column) ?? $column) : $column;
    }
}
