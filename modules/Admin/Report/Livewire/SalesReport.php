<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ReportRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * GMV, orders, commission and average order value for a window, with the
 * store breakdown behind them. Delivered orders and completed service bookings,
 * dated by that day — the rule settlement uses — and the tiles and table are the same window read
 * from the same repository, so they can never disagree.
 */
#[Layout('cuba.layouts.master')]
class SalesReport extends DataTable
{
    use ReadsReportWindow;

    protected function tableQuery(): Builder
    {
        return app(ReportRepositoryContract::class)->storeBreakdownQuery($this->from(), $this->to(), $this->verticalId());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Sales by store')
            ->columns([
                Column::text('store_name', 'Store')->clamp()->sortable()->searchable(),
                Column::text('category.name', 'Category'),
                Column::text('city', 'City')->sortable()->searchable(),
                Column::number('delivered_count', 'Orders')->sortable(),
                Column::number('booked_count', 'Bookings')->sortable(),
                Column::money('gmv_paise', 'GMV')->sortable(),
                Column::money('commission_paise', 'Commission')->sortable(),
                Column::money('payout_paise', 'Owed to store')->sortable(),
            ])
            ->filters([
                Filter::dateRange('delivered', 'Delivered or completed between')->custom(),
                Filter::select('business_type', 'Business type', app(CatalogRepositoryContract::class)->businessTypeOptions())->custom(),
            ])
            ->defaultSort('gmv_paise', 'desc')
            ->perPage(25)
            ->searchPlaceholder('Store or city…')
            ->emptyMessage('No store delivered an order or completed a booking in this window.')
            ->exportAs('sales-report');
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $reports = app(ReportRepositoryContract::class);
        $orders = $reports->totals($this->from(), $this->to(), $this->verticalId());
        $bookings = $reports->bookingTotals($this->from(), $this->to(), $this->verticalId());
        $totals = $orders->plus($bookings);

        return view('admin::report.page', [
            'active' => 'sales',
            'config' => $config,
            'rows' => $this->rows($config),
            'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Delivered orders', 'value' => number_format($totals->orders), 'icon' => 'fa-bag-shopping', 'tone' => 'primary',
                    'hint' => 'and '.number_format($totals->bookings).' completed '.str('booking')->plural($totals->bookings)],
                ['label' => 'GMV', 'value' => $totals->gmv->format(), 'icon' => 'fa-chart-line', 'tone' => 'info'],
                ['label' => 'Commission earned', 'value' => $totals->commission->format(), 'icon' => 'fa-percent', 'tone' => 'success'],
                ['label' => 'Average order value', 'value' => $orders->averageOrderValue()->format(), 'icon' => 'fa-scale-balanced', 'tone' => 'warning'],
            ],
            'insight' => 'admin::report.insights.in-flight',
            'insightData' => [
                'storeShare' => $totals->storeShare()->format(),
                'inFlight' => $reports->inFlightCount($this->verticalId()),
            ],
        ])->layoutData([
            'pageTitle' => 'Sales report',
            'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Sales by store']],
        ]);
    }
}
