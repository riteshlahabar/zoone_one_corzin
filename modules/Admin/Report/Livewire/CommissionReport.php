<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Enums\BusinessType;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Order;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * The commission ledger: one row per delivered order, with what it earned
 * ZooneOne and what it owes the store. The tiles also count completed service
 * bookings, whose rows are in the Bookings report. The store filter is a plain column
 * compare on orders.seller_id, so the kit applies it.
 */
#[Layout('cuba.layouts.master')]
class CommissionReport extends DataTable
{
    use ReadsReportWindow;

    /**
     * Point 79: earned commission (delivered orders) by default; estimated
     * (placed, not yet delivered) and not earned (cancelled / rejected /
     * refunded — no commission kept) can be listed apart.
     */
    protected function tableQuery(): Builder
    {
        $stage = (string) ($this->filters['stage'] ?? 'earned');

        if ($stage === 'earned') {
            return app(ReportRepositoryContract::class)->deliveredOrderQuery($this->from(), $this->to(), $this->verticalId());
        }

        $statuses = $stage === 'estimated'
            ? ['placed', 'accepted', 'preparing', 'ready', 'dispatched']
            : ['cancelled', 'rejected', 'refunded'];

        return Order::query()
            ->whereIn('status', $statuses)
            ->when($this->from(), fn (Builder $q, $d) => $q->where('placed_at', '>=', $d))
            ->when($this->to(), fn (Builder $q, $d) => $q->where('placed_at', '<=', $d))
            ->when($this->verticalId(), fn (Builder $q, $t) => $q->whereHas('seller', fn (Builder $s) => $s->ofBusinessType(BusinessType::from($t))))
            ->with(['seller:id,seller_account_id,is_published,store_name,category_id', 'seller.category:id,name,parent_id,business_type']);
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        // 'stage' chooses the base query above; 'delivered' is the window.
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Commission ledger')
            ->columns([
                Column::text('order_number', 'Order')->sortable()->searchable(),
                Column::text('seller.store_name', 'Store')->searchable(),
                Column::text('seller.category.name', 'Category'),
                Column::dateTime('delivered_at', 'Delivered')->sortable(),
                Column::money('grand_total_paise', 'Order value')->sortable(),
                Column::money('commission_total_paise', 'Commission')->sortable(),
                Column::badge('status', 'Commission status'),
                Column::money('seller_payout_paise', 'Owed to store')->sortable(),
            ])
            ->filters([
                Filter::dateRange('delivered', 'Delivered between')->custom(),
                Filter::select('business_type', 'Business type', app(CatalogRepositoryContract::class)->businessTypeOptions())->custom(),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::select('stage', 'Commission', ['earned' => 'Earned (delivered)', 'estimated' => 'Estimated (not delivered yet)', 'void' => 'Not earned (cancelled / refunded)'])->custom()->placeholder('Earned (delivered)'),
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
        $reports = app(ReportRepositoryContract::class);
        $orders = $reports->totals($this->from(), $this->to(), $this->verticalId());
        $bookings = $reports->bookingTotals($this->from(), $this->to(), $this->verticalId());
        $totals = $orders->plus($bookings);
        $rate = $totals->gmv->isZero() ? 0.0 : $totals->commission->toPaise() * 100 / $totals->gmv->toPaise();

        return view('admin::report.page', [
            'active' => 'commission',
            'config' => $config,
            'rows' => $this->rows($config),
            'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Commission earned', 'value' => $totals->commission->format(), 'icon' => 'fa-sack-dollar', 'tone' => 'success',
                    'hint' => 'Orders '.$orders->commission->format().' + bookings '.$bookings->commission->format()],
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
