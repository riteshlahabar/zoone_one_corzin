<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/** Best sellers: units, revenue and commission per item, over delivered orders. */
#[Layout('cuba.layouts.master')]
class ProductReport extends DataTable
{
    use ReadsReportWindow;

    protected function tableQuery(): Builder
    {
        return app(MarketplaceReportRepositoryContract::class)->itemQuery($this->from(), $this->to(), $this->verticalId());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Products sold')
            ->columns([
                Column::text('name', 'Item')->clamp()->sortable()->searchable(),
                Column::text('unit_label', 'Unit'),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('category.name', 'Category'),
                Column::number('units_sold', 'Units sold')->sortable(),
                Column::money('revenue_paise', 'Revenue')->sortable(),
                Column::money('commission_paise', 'Commission')->sortable(),
            ])
            ->filters([
                Filter::dateRange('delivered', 'Delivered between')->custom(),
                Filter::select('business_type', 'Business type', app(CatalogRepositoryContract::class)->businessTypeOptions())->custom(),
            ])
            ->defaultSort('units_sold', 'desc')
            ->perPage(25)
            ->searchPlaceholder('Item or store…')
            ->emptyMessage('Nothing was delivered in this window.')
            ->exportAs('product-report');
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $totals = app(MarketplaceReportRepositoryContract::class)->itemTotals($this->from(), $this->to(), $this->verticalId());

        return view('admin::report.page', [
            'active' => 'products',
            'config' => $config,
            'rows' => $this->rows($config),
            'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Units sold', 'value' => number_format($totals['units']), 'icon' => 'fa-boxes-stacked', 'tone' => 'primary'],
                ['label' => 'Different items sold', 'value' => number_format($totals['items']), 'icon' => 'fa-tags', 'tone' => 'info'],
                ['label' => 'Item revenue', 'value' => Money::fromPaise($totals['revenuePaise'])->format(), 'icon' => 'fa-chart-line', 'tone' => 'success',
                    'hint' => 'Before delivery fees'],
                ['label' => 'Commission on items', 'value' => Money::fromPaise($totals['commissionPaise'])->format(), 'icon' => 'fa-percent', 'tone' => 'warning'],
            ],
        ])->layoutData([
            'pageTitle' => 'Product report',
            'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Products']],
        ]);
    }
}
