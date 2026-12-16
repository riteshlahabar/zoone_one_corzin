<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Enums\CommissionStage;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\CommissionLedgerRepositoryContract;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * The commission ledger: one row per delivered order and completed service
 * booking, with what it earned ZooneOne and what it owes the store. The store
 * filter is a plain column compare on seller_id, so the kit applies it.
 */
#[Layout('cuba.layouts.master')]
class CommissionReport extends DataTable
{
    use ReadsReportWindow;

    /**
     * Point 79: earned commission by default; estimated (not delivered or
     * completed yet) and not earned (cancelled / rejected / refunded — no
     * commission kept) can be listed apart.
     */
    protected function tableQuery(): Builder
    {
        $stage = CommissionStage::tryFrom((string) ($this->filters['stage'] ?? '')) ?? CommissionStage::Earned;

        return app(CommissionLedgerRepositoryContract::class)
            ->entries($stage, $this->from(), $this->to(), $this->verticalId())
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
                Column::text('reference', 'Order / booking')->sortable()->searchable(),
                Column::text('kind', 'Type')->under('reference')->sortable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('seller.category.name', 'Category')->under('seller.store_name'),
                Column::dateTime('dated_at', 'Date')->sortable(),
                Column::money('grand_total_paise', 'Value')->sortable(),
                Column::money('commission_paise', 'Commission')->sortable(),
                Column::badge('stage', 'Commission status'),
                Column::money('seller_payout_paise', 'Owed to store')->sortable(),
            ])
            ->filters([
                Filter::dateRange('delivered', 'Delivered or completed between')->custom(),
                Filter::select('business_type', 'Business type', app(CatalogRepositoryContract::class)->businessTypeOptions())->custom(),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::select('stage', 'Commission', ['earned' => 'Earned (delivered or completed)', 'estimated' => 'Estimated (not finished yet)', 'void' => 'Not earned (cancelled / refunded)'])->custom()->placeholder('Earned (delivered or completed)'),
            ])
            ->defaultSort('dated_at', 'desc')
            ->perPage(25)
            ->searchPlaceholder('Order, booking or store…')
            ->emptyMessage('No order or booking at this stage in this window.')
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
                ['label' => 'Sales value (GMV)', 'value' => $totals->gmv->format(), 'icon' => 'fa-chart-line', 'tone' => 'info'],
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
