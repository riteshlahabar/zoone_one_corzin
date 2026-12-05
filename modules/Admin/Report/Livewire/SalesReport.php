<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Support\IstDate;
use App\Support\SalesTotals;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Menu 10 — GMV, orders, commission and average order value for a window, with
 * the store breakdown behind them.
 *
 * A DataTable, so the breakdown gets the kit's sorting, pagination and
 * CSV / XLSX / XLS export rather than a second implementation of all three —
 * and the tiles are the same window summed, read from the same repository, so
 * the tiles and the table can never disagree.
 *
 * **Delivered orders only**, dated by delivery. That is the rule in
 * ReportRepository and in SalesTotals, and it is the same rule settlement uses:
 * a report that counted orders nobody has received would contradict every
 * other money figure in this panel.
 *
 * Both filters are ->custom(): neither is a where on `sellers`. The window and
 * the vertical shape the *aggregates*, which are built in tableQuery() from
 * these same values — see applyCustomFilter().
 */
#[Layout('cuba.layouts.master')]
class SalesReport extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(ReportRepositoryContract::class)->storeBreakdownQuery(
            from: $this->from(),
            to: $this->to(),
            superCategoryId: $this->verticalId(),
        );
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Sales report')
            ->columns([
                Column::text('store_name', 'Store')->sortable()->searchable(),
                Column::text('superCategory.name', 'Vertical'),
                Column::text('city', 'City')->sortable()->searchable(),
                Column::number('delivered_count', 'Delivered')->sortable(),
                Column::money('gmv_paise', 'GMV')->sortable(),
                Column::money('commission_paise', 'Commission')->sortable(),
                Column::money('payout_paise', 'Owed to store')->sortable(),
            ])
            ->filters([
                Filter::dateRange('delivered', 'Delivered between')->custom(),
                Filter::select(
                    'super_category_id',
                    'Vertical',
                    app(CatalogRepositoryContract::class)->superCategoryOptions(),
                )->custom(),
            ])
            ->defaultSort('gmv_paise', 'desc')
            ->perPage(25)
            ->searchPlaceholder('Store or city…')
            ->emptyMessage('No store delivered an order in this window.')
            ->exportAs('sales-report');
    }

    public function render(): View
    {
        $config = $this->tableConfig();

        return view('admin::report.sales', [
            'config' => $config,
            'rows' => $this->rows($config),
            'totals' => $this->totals(),
            'inFlight' => app(ReportRepositoryContract::class)->inFlightCount($this->verticalId()),
            'windowLabel' => $this->windowLabel(),
        ])->layoutData([
            'pageTitle' => 'Sales report',
            'breadcrumbs' => [['label' => 'Reports'], ['label' => 'Sales']],
        ]);
    }

    /**
     * Both filters are applied in tableQuery(), where the aggregates are built
     * from them. They are declared ->custom() so the kit does not try to
     * compare a `delivered` or a `super_category_id` column on `sellers` —
     * which is the right column for the vertical but the wrong place to apply
     * it, since it must constrain the sums and not just the rows.
     */
    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        //
    }

    /** The window summed — the same repository call the tiles and table share. */
    private function totals(): SalesTotals
    {
        return app(ReportRepositoryContract::class)->totals(
            from: $this->from(),
            to: $this->to(),
            superCategoryId: $this->verticalId(),
        );
    }

    private function from(): ?CarbonImmutable
    {
        return IstDate::parse($this->filters['delivered']['from'] ?? null);
    }

    /** Inclusive, so a one-day window holds that whole Indian day. */
    private function to(): ?CarbonImmutable
    {
        return IstDate::parse($this->filters['delivered']['to'] ?? null, endOfDay: true);
    }

    private function verticalId(): ?int
    {
        $value = $this->filters['super_category_id'] ?? null;

        return ($value === null || $value === '') ? null : (int) $value;
    }

    private function windowLabel(): string
    {
        $from = $this->from();
        $to = $this->to();

        return match (true) {
            $from !== null && $to !== null => IstDate::date($from).' to '.IstDate::date($to),
            $from !== null => 'from '.IstDate::date($from),
            $to !== null => 'up to '.IstDate::date($to),
            default => 'all time',
        };
    }
}
