<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire\Concerns;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\ColumnFormat;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\ExportHandler;
use App\Support\LikePattern;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Search, sort, server-side pagination and CSV export for the
 * engagement lists (wishlist, favourite stores, recently viewed, reviews).
 *
 * The same shape as Modules\Customer\Order\Livewire\Concerns\ListsOwnOrders:
 * one TableConfig is the sort whitelist and the export layout, so the file
 * cannot disagree with the screen. A screen supplies three things —
 * baseQuery(), already scoped to Auth::id() by its repository; listConfig();
 * and searchColumn(), the one joined column the search box matches.
 *
 * No import: a customer uploading a wishlist into the marketplace is not a
 * feature, the same call order history made.
 */
trait ListsSavedRows
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** '' keeps the repository's newest-first order; else "<column key>:<asc|desc>". */
    #[Url(as: 'sort', except: '')]
    public string $sort = '';

    public int $perPage = 12;

    abstract protected function baseQuery(): Builder;

    abstract protected function listConfig(): TableConfig;

    abstract protected function searchColumn(): string|Expression;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        if ($this->chosenSort($this->listConfig()) === null) {
            $this->sort = '';
        }

        $this->resetPage();
    }

    public function export(string $format): ?StreamedResponse
    {
        if (! in_array($format, ExportHandler::FORMATS, true)) {
            session()->flash('error', 'That export format is not available.');

            return null;
        }

        $config = $this->listConfig();

        return app(ExportHandler::class)->download(
            query: $this->filteredQuery($config),
            config: $config,
            format: $format,
        );
    }

    protected function pagedRows(TableConfig $config): LengthAwarePaginator
    {
        return $this->filteredQuery($config)->paginate($this->perPage)->withQueryString();
    }

    /**
     * The sort box: newest first, then both directions of every sortable
     * column, so the option values are exactly what updatedSort() accepts.
     *
     * @return array<string, string> value => label
     */
    protected function sortOptions(TableConfig $config, string $newestLabel): array
    {
        $options = ['' => $newestLabel];

        foreach ($config->columns as $column) {
            if ($column->sortable) {
                $text = $column->format === ColumnFormat::Text;
                $options[$column->key.':asc'] = $column->label.($text ? ': A to Z' : ': low to high');
                $options[$column->key.':desc'] = $column->label.($text ? ': Z to A' : ': high to low');
            }
        }

        return $options;
    }

    /** @return array{0: Column, 1: string}|null */
    private function chosenSort(TableConfig $config): ?array
    {
        [$key, $direction] = array_pad(explode(':', $this->sort, 2), 2, '');
        $column = $key === '' ? null : $config->findColumn($key);

        if ($column === null || ! $column->sortable || ! in_array($direction, ['asc', 'desc'], true)) {
            return null;
        }

        return [$column, $direction];
    }

    protected function filteredQuery(TableConfig $config): Builder
    {
        $query = $this->baseQuery();
        $term = trim($this->search);

        if ($term !== '') {
            $query->where($this->searchColumn(), 'like', LikePattern::contains($term));
        }

        $chosen = $this->chosenSort($config);

        // The repository's own newest-first order stands unless a column was
        // chosen; a chosen one replaces it, with the id as the tiebreaker so
        // LIMIT/OFFSET pages never repeat or drop a row.
        if ($chosen !== null) {
            [$column, $direction] = $chosen;
            $query->reorder($column->databaseColumn(), $direction)
                ->orderByDesc($query->getModel()->qualifyColumn('id'));
        }

        return $query;
    }
}
