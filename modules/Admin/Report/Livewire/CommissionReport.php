<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * The commission ledger: one row per delivered order, with what it earned
 * ZooneOne and what it owes the store. The store filter is a plain column
 * compare on orders.seller_id, so the kit applies it.
 */
#[Layout('cuba.layouts.master')]
class CommissionReport extends DataTable
{
    use ReadsReportWindow;

    protected function tableQuery(): Builder
    {
        return app(ReportRepositoryContract::class)->deliveredOrderQuery($this->from(), $this->to(), $this->verticalId());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Commission ledger')
            ->columns([
                Column::text('order_number', 'Order')->sortable()->searchable(),
                Column::text('seller.store_name', 'Store')->searchable(),
                Column::text('seller.superCategory.name', 'Vertical'),
                Column::dateTime('delivered_at', 'Delivered')->sortable(),
                Column::money('grand_total_paise', 'Order value')->sortable(),
                Column::money('commission_total_paise', 'Commission')->sortable(),
                Column::money('seller_payout_paise', 'Owed to store')->sortable(),
            ])
            ->filters([
                Filter::dateRange('delivered', 'Delivered between')->custom(),
                Filter::select('super_category_id', 'Vertical', app(CatalogRepositoryContract::class)->superCategoryOptions())->custom(),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
            ])
            ->defaultSort('delivered_at', 'desc')
            ->perPage(25)
            ->searchPlaceholder('Order number or store…')
            ->emptyMessage('No delivered orders in this window, so no commission was earned.')
            ->exportAs('commission-report');
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $totals = app(ReportRepositoryContract::class)->totals($this->from(), $this->to(), $this->verticalId());
        $rate = $totals->gmv->isZero() ? 0.0 : $totals->commission->toPaise() * 100 / $totals->gmv->toPaise();

        return view('admin::report.page', [
            'active' => 'commission',
            'config' => $config,
            'rows' => $this->rows($config),
            'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Commission earned', 'value' => $totals->commission->format(), 'icon' => 'fa-sack-dollar', 'tone' => 'success'],
                ['label' => 'Order value (GMV)', 'value' => $totals->gmv->format(), 'icon' => 'fa-chart-line', 'tone' => 'info'],
                ['label' => 'Effective take rate', 'value' => number_format($rate, 2).'%', 'icon' => 'fa-percent', 'tone' => 'primary',
                    'hint' => 'Commission ÷ GMV'],
                ['label' => 'Owed to stores', 'value' => $totals->storeShare()->format(), 'icon' => 'fa-hand-holding-dollar', 'tone' => 'warning'],
            ],
        ])->layoutData([
            'pageTitle' => 'Commission report',
            'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Commission']],
        ]);
    }
}
