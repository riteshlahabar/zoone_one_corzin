<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\SellerActivityRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Stores the nightly inactivity sweep deactivated — when, by whom, why and
 * how long the owner has been away — and, on the second view, the approved
 * stores the sweep will take next unless their owner comes back.
 *
 * Read-only. Reactivating is a decision with a written note, taken on the
 * store's review screen where its KYC is in front of the operator; the row
 * button goes there. No import: a status is a decision, never a file row.
 */
#[Layout('cuba.layouts.master')]
class InactiveSellerList extends DataTable
{
    /** How far ahead of the sweep a store is shown as at risk. */
    public const WARN_DAYS = 7;

    /** @var array<string, string> */
    private const SCOPES = [
        'inactive' => 'Deactivated',
        'at-risk' => 'Will be deactivated soon',
    ];

    public function mount(): void
    {
        if (! array_key_exists((string) ($this->filters['scope'] ?? ''), self::SCOPES)) {
            $this->filters['scope'] = 'inactive';
        }

        parent::mount();
    }

    public function showScope(string $scope): void
    {
        $this->filters['scope'] = array_key_exists($scope, self::SCOPES) ? $scope : 'inactive';
        $this->resetPage();
    }

    /** Both scopes are tabs with a message of their own. */
    protected function openingFilters(): array
    {
        return ['scope' => (string) $this->filters['scope']];
    }

    protected function tableQuery(): Builder
    {
        $activity = app(SellerActivityRepositoryContract::class);

        return $this->atRisk()
            ? $activity->atRiskQuery($this->quietSince())
            : $activity->inactiveQuery();
    }

    protected function tableConfig(): TableConfig
    {
        $columns = [
            Column::text('store_name', 'Store')->clamp()->sortable()->searchable(),
            Column::text('owner.name', 'Owner')->searchable(),
            Column::text('phone', 'Phone')->searchable(),
            Column::text('city', 'City')->sortable()->searchable(),
            Column::text('category.name', 'Category'),
            Column::dateTime('last_active_at', 'Last active')->sortable(),
            Column::number('idle_days', 'Days idle'),
        ];

        $columns = $this->atRisk()
            ? [...$columns, Column::date('inactivity_due_at', 'Deactivates on')]
            : [...$columns,
                Column::dateTime('status_changed_at', 'Deactivated on')->sortable(),
                Column::text('status_changed_by_label', 'Deactivated by'),
                Column::text('status_reason', 'Reason')->exportOnly(),
            ];

        return TableConfig::make($this->atRisk() ? 'Sellers about to be deactivated' : 'Deactivated sellers')
            ->columns($columns)
            ->filters([
                Filter::select('scope', 'Show', self::SCOPES)->custom()->placeholder('Deactivated'),
            ])
            ->rowActions([RowAction::view($this->atRisk() ? 'Open store' : 'Review & reactivate')])
            ->defaultSort('last_active_at', 'asc')
            ->searchPlaceholder('Store, owner, phone or city…')
            ->emptyMessage($this->atRisk()
                ? 'No approved store is close to the inactivity limit.'
                : 'No store is deactivated for inactivity right now.')
            ->exportAs($this->atRisk() ? 'sellers-at-risk' : 'deactivated-sellers');
    }

    /** The scope chooses the base query in tableQuery(); nothing to add here. */
    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        //
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.seller.review', ['id' => $id], navigate: true);
        }
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $activity = app(SellerActivityRepositoryContract::class);

        return view('admin::seller.inactive', [
            'config' => $config,
            'rows' => $this->rows($config),
            'scope' => $this->atRisk() ? 'at-risk' : 'inactive',
            'inactiveCount' => $activity->inactiveCount(),
            'atRiskCount' => $activity->atRiskCount($this->quietSince()),
            'days' => $this->windowDays(),
            'warnDays' => self::WARN_DAYS,
        ])->layoutData([
            'pageTitle' => 'Deactivated sellers',
            'breadcrumbs' => [['label' => 'Sellers', 'route' => 'admin.seller.index'], ['label' => 'Deactivated']],
        ]);
    }

    private function atRisk(): bool
    {
        return ($this->filters['scope'] ?? 'inactive') === 'at-risk';
    }

    /** Idle since this instant means the sweep reaches the store within WARN_DAYS. */
    private function quietSince(): CarbonImmutable
    {
        return IstDate::now()->subDays(max(1, $this->windowDays() - self::WARN_DAYS));
    }

    private function windowDays(): int
    {
        return (int) config('seller.inactivity.days');
    }
}
