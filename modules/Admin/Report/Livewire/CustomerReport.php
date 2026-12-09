<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * Who bought in the window, how much they spent, and which stores they bought
 * from. A customer counts once an order reached them — the delivered rule.
 */
#[Layout('cuba.layouts.master')]
class CustomerReport extends DataTable
{
    use ReadsReportWindow;

    protected function tableQuery(): Builder
    {
        return app(MarketplaceReportRepositoryContract::class)->customerQuery($this->from(), $this->to());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Customers')
            ->columns([
                Column::text('name', 'Customer')->sortable()->searchable(),
                Column::text('email', 'Email')->searchable(),
                Column::text('phone', 'Phone')->searchable(),
                Column::text('ordered_store_names', 'Bought from')->searchableOn('orderedStores.store_name'),
                Column::number('delivered_count', 'Delivered orders')->sortable(),
                Column::money('spend_paise', 'Spend')->sortable(),
                Column::dateTime('last_delivered_at', 'Last delivery')->sortable(),
                Column::date('created_at', 'Joined')->sortable(),
            ])
            ->filters([
                Filter::dateRange('delivered', 'Delivered between')->custom(),
                Filter::select('seller', 'Bought from', app(SellerRepositoryContract::class)->sellerOptions())->custom(),
            ])
            ->defaultSort('spend_paise', 'desc')
            ->perPage(25)
            ->searchPlaceholder('Name, email, phone or store…')
            ->emptyMessage('No customer received an order in this window.')
            ->exportAs('customer-report');
    }

    /** Bought from a store: an existence check on their delivered orders. */
    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key !== 'seller' || ! is_numeric($value)) {
            return;
        }

        $query->whereHas('orders', fn (Builder $q) => $q->where('seller_id', (int) $value)->payoutEligible());
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $totals = app(MarketplaceReportRepositoryContract::class)->customerTotals($this->from(), $this->to());
        $repeatRate = $totals['buyers'] > 0 ? round($totals['repeat'] * 100 / $totals['buyers']) : 0;

        return view('admin::report.page', [
            'active' => 'customers',
            'config' => $config,
            'rows' => $this->rows($config),
            'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Customer accounts', 'value' => number_format($totals['customers']), 'icon' => 'fa-users', 'tone' => 'primary'],
                ['label' => 'Joined in window', 'value' => number_format($totals['joined']), 'icon' => 'fa-user-plus', 'tone' => 'info'],
                ['label' => 'Buyers in window', 'value' => number_format($totals['buyers']), 'icon' => 'fa-bag-shopping', 'tone' => 'success'],
                ['label' => 'Repeat buyers', 'value' => number_format($totals['repeat']), 'icon' => 'fa-rotate', 'tone' => 'warning',
                    'hint' => $repeatRate.'% of buyers ordered twice or more'],
            ],
        ])->layoutData([
            'pageTitle' => 'Customer report',
            'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Customers']],
        ]);
    }
}
