<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Enums\PayoutStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Payout;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/** Requirement 12.3: store-wise settlements report. */
#[Layout('cuba.layouts.master')]
class SettlementReport extends DataTable
{
    use ReadsReportWindow;

    protected function windowKey(): string
    {
        return 'period';
    }

    protected function tableQuery(): Builder
    {
        return $this->window(Payout::query()->with('seller:id,seller_account_id,is_published,store_name'));
    }

    private function window(Builder $q): Builder
    {
        return $q->when($this->from(), fn (Builder $q, $d) => $q->where('period_end', '>=', $d->format('Y-m-d')))
            ->when($this->to(), fn (Builder $q, $d) => $q->where('period_end', '<=', $d->format('Y-m-d')));
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Settlements report')
            ->columns([
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::date('period_start', 'From')->sortable(),
                Column::date('period_end', 'To')->under('period_start', 'to')->sortable(),
                Column::number('orders_count', 'Lines'),
                Column::money('gross_paise', 'Sales')->sortable(),
                Column::money('commission_paise', 'Commission')->under('gross_paise', 'Commission')->sortable(),
                Column::money('net_paise', 'To the store')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::text('reference', 'Payment reference')->under('status'),
                Column::dateTime('paid_at', 'Paid')->under('status')->sortable(),
            ])
            ->filters([
                Filter::dateRange('period', 'Period ending between')->custom(),
                Filter::select('status', 'Status', PayoutStatus::options()),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
            ])
            ->defaultSort('period_end', 'desc')->perPage(25)
            ->emptyMessage('No settlements in this window.')
            ->exportAs('settlements-report');
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $base = fn () => $this->window(Payout::query());

        return view('admin::report.page', [
            'active' => 'settlements', 'config' => $config, 'rows' => $this->rows($config), 'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Settlements', 'value' => (string) $base()->count(), 'icon' => 'fa-file-invoice', 'tone' => 'primary'],
                ['label' => 'To stores', 'value' => Money::fromDecimal((string) $base()->sum('net'))->format(), 'icon' => 'fa-hand-holding-dollar', 'tone' => 'success'],
                ['label' => 'Paid', 'value' => Money::fromDecimal((string) $base()->where('status', PayoutStatus::Paid->value)->sum('net'))->format(), 'icon' => 'fa-check', 'tone' => 'info'],
                ['label' => 'Commission', 'value' => Money::fromDecimal((string) $base()->sum('commission'))->format(), 'icon' => 'fa-percent', 'tone' => 'warning'],
            ],
        ])->layoutData(['pageTitle' => 'Settlements report', 'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Settlements']]]);
    }
}
