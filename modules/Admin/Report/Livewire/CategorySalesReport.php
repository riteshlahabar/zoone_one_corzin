<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Category;
use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * Requirement 12.3: sales by marketplace category — delivered order lines and
 * completed bookings, after discounts, with the commission they earned.
 */
#[Layout('cuba.layouts.master')]
class CategorySalesReport extends DataTable
{
    use ReadsReportWindow;

    protected function tableQuery(): Builder
    {
        return app(MarketplaceReportRepositoryContract::class)->categoryQuery($this->from(), $this->to());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Category sales')
            ->columns([
                Column::text('name', 'Category')->sortable()->searchable(),
                Column::badge('business_type', 'Type'),
                Column::number('orders_count', 'Orders')->sortable(),
                Column::number('bookings_count', 'Bookings')->sortable(),
                Column::number('units', 'Units')->sortable(),
                Column::money('sales_paise', 'Sales (after discounts)')->sortable(),
                Column::money('commission_paise', 'Commission')->sortable(),
            ])
            ->filters([Filter::dateRange('delivered', 'Delivered or completed between')->custom()])
            ->defaultSort('sales_paise', 'desc')->perPage(25)
            ->emptyMessage('No marketplace categories yet.')
            ->exportAs('category-sales-report');
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $rows = (clone $this->tableQuery())->get();

        return view('admin::report.page', [
            'active' => 'category-sales', 'config' => $config, 'rows' => $this->rows($config), 'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Sales', 'value' => Money::fromPaise((int) $rows->sum('sales_paise'))->format(), 'icon' => 'fa-chart-line', 'tone' => 'primary',
                    'hint' => 'After discounts, without delivery and visit fees'],
                ['label' => 'Commission', 'value' => Money::fromPaise((int) $rows->sum('commission_paise'))->format(), 'icon' => 'fa-percent', 'tone' => 'success'],
                ['label' => 'Units', 'value' => (string) $rows->sum('units'), 'icon' => 'fa-box', 'tone' => 'info', 'hint' => 'From orders; bookings are counted apart'],
                ['label' => 'Categories selling', 'value' => (string) $rows->filter(fn (Category $c): bool => $c->units > 0 || $c->bookings_count > 0)->count(), 'icon' => 'fa-shapes', 'tone' => 'warning'],
            ],
        ])->layoutData(['pageTitle' => 'Category sales', 'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Category sales']]]);
    }
}
