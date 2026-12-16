<?php

declare(strict_types=1);

namespace App\Livewire\Crud;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Every list screen in both panels extends this. It owns sorting, searching,
 * filtering, server-side pagination and exports, so no screen rebuilds them.
 *
 * A screen supplies two things and nothing more: tableQuery() and tableConfig().
 */
abstract class DataTable extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'sort', except: '')]
    public string $sortColumn = '';

    /** @var array{variant: string, text: string}|null The last action's message, shown above the table. */
    public ?array $notice = null;

    #[Url(as: 'dir', except: '')]
    public string $sortDirection = '';

    /** @var array<string, mixed> */
    #[Url(as: 'f', except: [])]
    public array $filters = [];

    public int $perPage = 15;

    /** Cuba pagination markup, so Laravel's default Tailwind views are never used. */
    protected string $paginationTheme = 'bootstrap';

    /** The query this screen lists. Rebuilt per request, never serialized. */
    abstract protected function tableQuery(): Builder;

    abstract protected function tableConfig(): TableConfig;

    public function mount(): void
    {
        $config = $this->tableConfig();

        if ($this->sortColumn === '') {
            $this->sortColumn = $config->sortColumn;
            $this->sortDirection = $config->sortDirection;
        }

        $this->perPage = $config->perPage;
    }

    public function render(): View
    {
        $config = $this->tableConfig();

        return view('crud.table-page', [
            'config' => $config,
            'rows' => $this->rows($config),
        ]);
    }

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

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilters(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->filters = [];
        $this->search = '';
        $this->resetPage();
    }

    public function hasActiveFilters(): bool
    {
        return $this->search !== '' || array_filter($this->filters, fn ($v) => $v !== '' && $v !== null) !== [];
    }

    /** Row buttons call this; the screen decides what each key means. */
    public function rowAction(string $key, int $id): void
    {
        if (! $this->tableConfig()->hasAction($key)) {
            return;
        }

        $this->notice = null;
        $this->handleRowAction($key, $id);
        $this->showFlashOnTable();
    }

    /**
     * A row, bulk or import action runs in a Livewire request, so a session
     * flash would only appear on some later page. It is shown above the
     * table now instead, unless the action is leaving the page.
     */
    protected function showFlashOnTable(): void
    {
        if (\Livewire\store($this)->has('redirect')) {
            return;
        }

        foreach (['error' => 'danger', 'warning' => 'warning', 'success' => 'success', 'info' => 'primary'] as $key => $variant) {
            if (session()->has($key)) {
                $this->notice ??= ['variant' => $variant, 'text' => (string) session($key)];
                session()->forget($key);
            }
        }
    }

    public function export(string $format): StreamedResponse
    {
        $config = $this->tableConfig();

        return app(ExportHandler::class)->download(
            query: $this->filteredQuery($config),
            config: $config,
            format: $format,
        );
    }

    /**
     * A screen overrides this to act on its own row buttons. Left non-abstract
     * so a read-only table needs no empty override.
     */
    protected function handleRowAction(string $key, int $id): void
    {
        //
    }

    /**
     * A screen overrides this for a filter that is not a plain column compare
     * (anything marked ->custom()).
     */
    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        //
    }

    /** @return LengthAwarePaginator<int, Model> */
    protected function rows(TableConfig $config): LengthAwarePaginator
    {
        return $this->filteredQuery($config)
            ->paginate($this->perPage)
            ->withQueryString();
    }

    /** Search + filters + sort, shared by the table and by every export. */
    protected function filteredQuery(TableConfig $config): Builder
    {
        $query = $this->tableQuery();

        $this->applySearch($query, $config);
        $this->applyFilters($query, $config);
        $this->applySort($query, $config);

        return $query;
    }

    protected function applySearch(Builder $query, TableConfig $config): void
    {
        $term = trim($this->search);
        $columns = $config->searchableColumns();

        if ($term === '' || $columns === []) {
            return;
        }

        $query->where(function (Builder $outer) use ($columns, $term): void {
            foreach ($columns as $column) {
                $this->applySearchToColumn($outer, $column, $term);
            }
        });
    }

    /** Dotted keys search the related table instead of a non-existent column. */
    private function applySearchToColumn(Builder $query, Column $column, string $term): void
    {
        $target = $column->databaseColumn();

        if (! str_contains($target, '.')) {
            $query->orWhere($target, 'like', LikePattern::contains($term));

            return;
        }

        [$relation, $related] = explode('.', $target, 2);

        $query->orWhereHas($relation, fn (Builder $q) => $q->where($related, 'like', LikePattern::contains($term)));
    }

    protected function applyFilters(Builder $query, TableConfig $config): void
    {
        foreach ($this->filters as $key => $value) {
            if ($value === '' || $value === null || $value === []) {
                continue;
            }

            $filter = $config->findFilter((string) $key);

            if ($filter === null || ! $filter->accepts($value)) {
                continue;
            }

            $filter->custom
                ? $this->applyCustomFilter($query, $filter->key, $value)
                : $this->applyStandardFilter($query, $filter, $value);
        }
    }

    private function applyStandardFilter(Builder $query, Filter $filter, mixed $value): void
    {
        $target = $filter->databaseColumn();

        if (! str_contains($target, '.')) {
            $filter->apply($query, $value);

            return;
        }

        [$relation, $related] = explode('.', $target, 2);

        $query->whereHas($relation, fn (Builder $q) => $q->where($related, $value));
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
