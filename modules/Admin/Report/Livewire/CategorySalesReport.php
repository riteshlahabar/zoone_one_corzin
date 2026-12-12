<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Enums\OrderStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Category;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * Requirement 12.3: sales by marketplace category — delivered order lines,
 * after discounts, with the commission they earned.
 */
#[Layout('cuba.layouts.master')]
class CategorySalesReport extends DataTable
{
    use ReadsReportWindow;

    protected function tableQuery(): Builder
    {
        $lines = fn (string $expr): QueryBuilder => DB::table('order_lines')
            ->join('orders', 'orders.id', '=', 'order_lines.order_id')
            ->join('items', 'items.id', '=', 'order_lines.item_id')
            ->join('categories as sub', 'sub.id', '=', 'items.category_id')
            ->where('orders.status', OrderStatus::Delivered->value)
            ->whereColumn('sub.parent_id', 'categories.id')
            ->when($this->from(), fn ($q, $d) => $q->where('orders.delivered_at', '>=', $d))
            ->when($this->to(), fn ($q, $d) => $q->where('orders.delivered_at', '<=', $d))
            ->selectRaw($expr);

        return Category::query()->whereNull('parent_id')
            ->select('categories.id', 'categories.name', 'categories.business_type')
            ->selectSub($lines('COALESCE(SUM(order_lines.quantity), 0)'), 'units')
            ->selectSub($lines('COALESCE(SUM(order_lines.line_total - order_lines.discount), 0)'), 'sales')
            ->selectSub($lines('COALESCE(SUM(order_lines.commission), 0)'), 'commission_sum')
            ->selectSub($lines('COUNT(DISTINCT orders.id)'), 'orders_count');
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Category sales')
            ->columns([
                Column::text('name', 'Category')->sortable()->searchable(),
                Column::badge('business_type', 'Type'),
                Column::number('orders_count', 'Orders')->sortable(),
                Column::number('units', 'Units')->sortable(),
                Column::view('sales', 'Sales (after discounts)', 'admin::report.money-cell')->sortable(),
                Column::view('commission_sum', 'Commission', 'admin::report.money-cell')->sortable(),
            ])
            ->filters([Filter::dateRange('delivered', 'Delivered between')->custom()])
            ->defaultSort('sales', 'desc')->perPage(25)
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
                ['label' => 'Sales', 'value' => Money::fromDecimal((string) $rows->sum('sales'))->format(), 'icon' => 'fa-chart-line', 'tone' => 'primary'],
                ['label' => 'Commission', 'value' => Money::fromDecimal((string) $rows->sum('commission_sum'))->format(), 'icon' => 'fa-percent', 'tone' => 'success'],
                ['label' => 'Units', 'value' => (string) $rows->sum('units'), 'icon' => 'fa-box', 'tone' => 'info'],
                ['label' => 'Categories selling', 'value' => (string) $rows->where('units', '>', 0)->count(), 'icon' => 'fa-shapes', 'tone' => 'warning'],
            ],
        ])->layoutData(['pageTitle' => 'Category sales', 'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Category sales']]]);
    }
}
