<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Enums\SubscriptionStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\SubscriptionReportRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * Subscription revenue: what stores paid for plans, dated by the day an admin
 * confirmed the payment, beside what is running now and what renews soon.
 */
#[Layout('cuba.layouts.master')]
class SubscriptionReport extends DataTable
{
    use ReadsReportWindow;

    protected function windowKey(): string
    {
        return 'confirmed';
    }

    protected function tableQuery(): Builder
    {
        return app(SubscriptionRepositoryContract::class)->subscriptionQuery()
            ->when($this->from() !== null, fn (Builder $q) => $q->where('decided_at', '>=', $this->from()))
            ->when($this->to() !== null, fn (Builder $q) => $q->where('decided_at', '<=', $this->to()))
            ->when($this->from() !== null || $this->to() !== null, fn (Builder $q) => $q->whereNotNull('decided_at'));
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Subscriptions')
            ->columns([
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('plan_name', 'Plan')->sortable()->searchable(),
                Column::money('price_paise', 'Amount')->sortable(),
                Column::text('coupon_code', 'Plan coupon')->under('price_paise')->searchable(),
                Column::money('coupon_discount_paise', 'Coupon discount')->under('price_paise', 'Off')->sortable(),
                Column::badge('state', 'Status')->sortable('status'),
                Column::dateTime('decided_at', 'Confirmed')->sortable(),
                Column::date('starts_at', 'Starts')->sortable(),
                Column::date('ends_at', 'Ends')->sortable(),
                Column::text('payment_reference', 'Payment ref')->searchable(),
            ])
            ->filters([
                Filter::dateRange('confirmed', 'Decided between')->custom(),
                Filter::select('status', 'Decision', SubscriptionStatus::options()),
                Filter::select('subscription_plan_id', 'Plan', app(SubscriptionRepositoryContract::class)->planOptions()),
            ])
            ->defaultSort('created_at', 'desc')
            ->perPage(25)
            ->searchPlaceholder('Store, plan or payment reference…')
            ->emptyMessage('No subscriptions in this window.')
            ->exportAs('subscription-report');
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $reports = app(SubscriptionReportRepositoryContract::class);
        $totals = $reports->totals($this->from(), $this->to());

        return view('admin::report.page', [
            'active' => 'subscriptions',
            'config' => $config,
            'rows' => $this->rows($config),
            'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Subscription revenue', 'value' => Money::fromPaise($totals['revenuePaise'])->format(), 'icon' => 'fa-sack-dollar', 'tone' => 'warning',
                    'hint' => $totals['sold'].' '.str('plan')->plural($totals['sold']).' confirmed'
                        .($totals['couponDiscountPaise'] > 0 ? ', after '.Money::fromPaise($totals['couponDiscountPaise'])->format().' of plan coupons' : '')],
                ['label' => 'Running now', 'value' => number_format($totals['running']), 'icon' => 'fa-crown', 'tone' => 'success'],
                ['label' => 'Ending in 7 days', 'value' => number_format($totals['expiringSoon']), 'icon' => 'fa-hourglass-half', 'tone' => 'danger',
                    'hint' => 'Stores to remind about renewal'],
                ['label' => 'Awaiting payment check', 'value' => number_format($totals['pending']), 'icon' => 'fa-clock', 'tone' => 'primary'],
            ],
            'insight' => 'admin::report.insights.by-plan',
            'insightData' => ['plans' => $reports->byPlan($this->from(), $this->to()), 'total' => $totals['revenuePaise']],
        ])->layoutData([
            'pageTitle' => 'Subscription report',
            'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Subscriptions']],
        ]);
    }
}
