<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Enums\PaymentStatus;
use App\Enums\RefundRequestStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/** Requirement 12.3: refunds report — refund requests and money given back online. */
#[Layout('cuba.layouts.master')]
class RefundReport extends DataTable
{
    use ReadsReportWindow;

    protected function windowKey(): string
    {
        return 'raised';
    }

    protected function tableQuery(): Builder
    {
        return $this->window(RefundRequest::query()->with(['order:id,order_number', 'seller:id,seller_account_id,is_published,store_name']));
    }

    private function window(Builder $q, string $column = 'created_at'): Builder
    {
        return $q->when($this->from(), fn (Builder $q, $d) => $q->where($column, '>=', $d))
            ->when($this->to(), fn (Builder $q, $d) => $q->where($column, '<=', $d));
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Refunds report')
            ->columns([
                Column::text('order.order_number', 'Order')->searchable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('request_type', 'Type'),
                Column::text('reason', 'Reason'),
                Column::badge('status', 'Status')->sortable(),
                Column::money('approved_paise', 'Approved')->sortable('approved_amount'),
                Column::dateTime('created_at', 'Raised')->sortable(),
                Column::dateTime('decided_at', 'Decided')->sortable(),
            ])
            ->filters([
                Filter::dateRange('raised', 'Raised between')->custom(),
                Filter::select('status', 'Status', RefundRequestStatus::options()),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
            ])
            ->defaultSort('created_at', 'desc')->perPage(25)
            ->emptyMessage('No refund requests in this window.')
            ->exportAs('refunds-report');
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $refunded = $this->window(Payment::query()->where('status', PaymentStatus::Refunded->value), 'refunded_at');

        return view('admin::report.page', [
            'active' => 'refunds', 'config' => $config, 'rows' => $this->rows($config), 'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Refund requests', 'value' => (string) $this->window(RefundRequest::query())->count(), 'icon' => 'fa-rotate-left', 'tone' => 'primary'],
                ['label' => 'Approved amount', 'value' => Money::fromDecimal((string) $this->window(RefundRequest::query())->sum('approved_amount'))->format(), 'icon' => 'fa-check', 'tone' => 'success'],
                ['label' => 'Refunded online', 'value' => Money::fromDecimal((string) (clone $refunded)->sum('amount'))->format(), 'icon' => 'fa-credit-card', 'tone' => 'warning', 'hint' => 'Cancelled orders and bookings paid online'],
                ['label' => 'Online refunds', 'value' => (string) (clone $refunded)->count(), 'icon' => 'fa-list', 'tone' => 'info'],
            ],
        ])->layoutData(['pageTitle' => 'Refunds report', 'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Refunds']]]);
    }
}
