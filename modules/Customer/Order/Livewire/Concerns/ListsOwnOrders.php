<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire\Concerns;

use App\Enums\OrderStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\ExportHandler;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The order-history list: its tabs, its search, its sort and its exports.
 *
 * Shape is borrowed from App\Livewire\Crud\DataTable, which does exactly this
 * for the admin and seller panels — one TableConfig declares the columns, and
 * that same declaration is the sort whitelist and the export layout, so the
 * file can never disagree with the screen. The panels' Cuba table view is the
 * only part not reused: this screen is the design's card grid.
 *
 * The starting query is always OrderRepository::historyQuery(Auth::id()), so
 * the customer id is in the where clause of the list AND of every export.
 */
trait ListsOwnOrders
{
    /** Design tabs, mapped onto the statuses the domain actually has. */
    private const TABS = [
        'all' => 'All orders',
        'progress' => 'In progress',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    private const PERIODS = [
        'all' => 'All time',
        'recent' => 'Last 30 days',
        'older' => 'Older orders',
    ];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'tab', except: 'all')]
    public string $tab = 'all';

    #[Url(as: 'period', except: 'all')]
    public string $period = 'all';

    #[Url(as: 'sort', except: 'placed_at')]
    public string $sortColumn = 'placed_at';

    #[Url(as: 'dir', except: 'desc')]
    public string $sortDirection = 'desc';

    public int $perPage = 8;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = isset(self::TABS[$tab]) ? $tab : 'all';
        $this->resetPage();
    }

    public function updatedPeriod(): void
    {
        $this->period = isset(self::PERIODS[$this->period]) ? $this->period : 'all';
        $this->resetPage();
    }

    /** Toggles direction on the active column, otherwise sorts the new one. */
    public function sortBy(string $key): void
    {
        $column = $this->historyConfig()->findColumn($key);

        if ($column === null || ! $column->sortable) {
            return;
        }

        if ($this->sortColumn === $key) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $key;
            $this->sortDirection = 'desc';
        }

        $this->resetPage();
    }

    /** CSV of exactly the rows on screen — ExportHandler's job. */
    public function export(string $format): ?StreamedResponse
    {
        if (! in_array($format, ExportHandler::FORMATS, true)) {
            session()->flash('error', 'That export format is not available.');

            return null;
        }

        $config = $this->historyConfig();

        return app(ExportHandler::class)->download(
            query: $this->filteredQuery($config),
            config: $config,
            format: $format,
        );
    }

    /** @return LengthAwarePaginator<int, Order> */
    protected function pagedOrders(TableConfig $config): LengthAwarePaginator
    {
        return app(OrderRepositoryContract::class)
            ->withPhotos($this->filteredQuery($config))
            ->paginate($this->perPage)->withQueryString();
    }

    /** Tab + period + search + sort. Shared by the grid and by every export. */
    protected function filteredQuery(TableConfig $config): Builder
    {
        $query = app(OrderRepositoryContract::class)->historyQuery((int) Auth::id());

        $this->applyTab($query);
        $this->applyPeriod($query);
        $this->applySearch($query);
        $this->applySort($query, $config);

        return $query;
    }

    /** @return list<Column> The sort bar: the columns the config marks sortable. */
    protected function sortableColumns(TableConfig $config): array
    {
        return array_values(array_filter($config->columns, fn (Column $c): bool => $c->sortable));
    }

    private function applyTab(Builder $query): void
    {
        $statuses = $this->statusesForTab();

        if ($statuses !== []) {
            $query->whereIn('status', $statuses);
        }
    }

    /** @return list<string> */
    private function statusesForTab(): array
    {
        $cases = match ($this->tab) {
            'progress' => [
                OrderStatus::PendingPayment, OrderStatus::Placed, OrderStatus::Accepted,
                OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Dispatched,
            ],
            'delivered' => [OrderStatus::Delivered],
            'cancelled' => [OrderStatus::Cancelled, OrderStatus::Rejected, OrderStatus::Refunded],
            default => [],
        };

        return array_map(fn (OrderStatus $status): string => $status->value, $cases);
    }

    /** Thirty days, on the clock created_at is written in (see App\Support\IstDate). */
    private function applyPeriod(Builder $query): void
    {
        if ($this->period === 'all') {
            return;
        }

        $cutoff = now()->subDays(30);

        $this->period === 'recent'
            ? $query->where('created_at', '>=', $cutoff)
            : $query->where('created_at', '<', $cutoff);
    }

    /** Order number or item name, as the design's placeholder promises. */
    private function applySearch(Builder $query): void
    {
        $term = trim($this->search);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $outer) use ($term): void {
            $outer->where('order_number', 'like', LikePattern::contains($term))
                ->orWhereHas('lines', fn (Builder $q) => $q->where('item_name', 'like', LikePattern::contains($term)));
        });
    }

    /**
     * historyQuery() arrives ordered newest-id-first, so a chosen sort has to
     * replace that order rather than queue behind it.
     *
     * The id tiebreaker is not decoration: placed_at and status tie constantly,
     * and an unstable ORDER BY makes LIMIT/OFFSET pagination repeat and drop
     * rows between pages.
     */
    private function applySort(Builder $query, TableConfig $config): void
    {
        $column = $config->findColumn($this->sortColumn);
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $column === null || ! $column->sortable
            ? $query->reorder($config->sortColumn, $config->sortDirection)
            : $query->reorder($column->databaseColumn(), $direction);

        $query->orderByDesc('orders.id');
    }
}
