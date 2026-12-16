<?php

declare(strict_types=1);

namespace Modules\Admin\Subscription\Livewire;

use App\Enums\SubscriptionStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Every store's subscription requests and periods. Finding one, not deciding
 * it: activation and rejection happen on the detail screen, where the payment
 * reference is in front of the operator.
 *
 * No import: a subscription is a store's own request plus an admin decision,
 * and a row typed into a file would be a period nobody paid for.
 */
#[Layout('cuba.layouts.master')]
class SellerSubscriptionList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(SubscriptionRepositoryContract::class)->subscriptionQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Seller subscriptions')
            ->columns([
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('plan_name', 'Plan')->sortable()->searchable(),
                Column::money('price_paise', 'Amount')->sortable(),
                Column::text('coupon_code', 'Plan coupon')->under('price_paise')->searchable(),
                Column::money('coupon_discount_paise', 'Coupon discount')->under('price_paise', 'Off')->sortable(),
                Column::badge('state', 'Status')->sortable('status'),
                Column::text('payment_reference', 'Payment ref')->searchable(),
                Column::dateTime('created_at', 'Requested')->sortable(),
                Column::date('starts_at', 'Starts')->sortable(),
                Column::date('ends_at', 'Ends')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Decision', SubscriptionStatus::options()),
                Filter::select('period', 'Period', ['running' => 'Running now', 'expiring' => 'Ending in 7 days', 'expired' => 'Expired'])->custom(),
                Filter::select('subscription_plan_id', 'Plan', app(SubscriptionRepositoryContract::class)->planOptions()),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::dateRange('created_at', 'Requested'),
            ])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Store, plan or payment reference…')
            ->emptyMessage('No store has asked for a plan yet.')
            ->exportAs('seller-subscriptions');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key !== 'period') {
            return;
        }

        match ($value) {
            'running' => $query->runningAt(now()),
            'expiring' => $query->endingWithinDays(now(), 7),
            'expired' => $query->endedBy(now()),
            default => null,
        };
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.subscription.show', ['id' => $id], navigate: true);
        }
    }
}
