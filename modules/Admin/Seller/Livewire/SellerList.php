<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Enums\BusinessType;
use App\Enums\SellerStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Seller;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/** Menu 3 — the seller list, with a pending-KYC filter and applied-on dates. */
#[Layout('cuba.layouts.master')]
class SellerList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(SellerRepositoryContract::class)->query();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Stores')
            ->columns([
                Column::number('id', 'ID')->sortable(),
                Column::text('store_name', 'Store')->clamp()->sortable()->searchable(),
                Column::text('owner.name', 'Owner')->searchable(),
                Column::text('owner.phone', 'Mobile')->under('owner.name')->searchable(),
                Column::text('owner.email', 'Email')->under('owner.name')->searchable(),
                Column::number('stores_count', 'Stores')->under('owner.name', 'Stores:'),
                Column::text('category.name', 'Category')->under('store_name'),
                Column::text('city', 'City')->under('store_name')->sortable()->searchable(),
                Column::view('running_subscriptions_count', 'Subscription', 'admin::seller.subscription-cell')->under('status', 'Subscription:')->notExportable(),
                Column::badge('status', 'Status')->sortable(),
                Column::view('publish_requested_at', 'Publish request', 'admin::seller.publish-cell')->under('status')->notExportable(),
                Column::view('kyc', 'KYC', 'admin::seller.kyc-cell')->under('status', 'KYC:')->notExportable(),
                Column::number('documents_count', 'Docs')->under('status', 'Docs:')->sortable(),
                Column::date('created_at', 'Applied on')->sortable(),
                Column::date('approved_at', 'Approved on')->under('created_at', 'Approved')->sortable(),
                // What the inactivity sweep reads. Sortable, so "who has gone
                // quiet" is one click rather than a status filter after the fact.
                Column::date('last_active_at', 'Last active')->under('created_at', 'Active')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', SellerStatus::options()),
                // What the dashboard's "Active stores" counts: open to customers now.
                Filter::select('visibility', 'Customers see it', ['live' => 'Yes, live', 'hidden' => 'No'])->custom(),
                Filter::select('publish', 'Publish request', ['waiting' => 'Waiting for approval'])->custom(),
                Filter::select('business_type', 'Business type', app(CatalogRepositoryContract::class)->businessTypeOptions())->custom(),
                Filter::select('category_id', 'Marketplace category', app(CatalogRepositoryContract::class)->activeCategoryOptions())->searchable('category'),
                Filter::select('subscription', 'Subscription', ['running' => 'Running', 'none' => 'None running'])->custom(),
                Filter::select('kyc', 'KYC', ['pending' => 'Pending', 'done' => 'All verified'])->custom(),
                Filter::dateRange('created_at', 'Applied'),
            ])
            ->rowActions([
                RowAction::view('Review'),
                // Point 61: only the decisions the current status allows; each opens the
                // review screen, where the reason is entered and the transition is checked.
                RowAction::make('approve', 'Approve')->icon('check')->variant('success')
                    ->visibleWhen(fn ($row) => $row->status === SellerStatus::Pending),
                RowAction::make('reject', 'Reject')->icon('x')->variant('danger')
                    ->visibleWhen(fn ($row) => $row->status === SellerStatus::Pending),
                RowAction::make('suspend', 'Suspend')->icon('pause')->variant('warning')
                    ->visibleWhen(fn ($row) => $row->status === SellerStatus::Approved),
                RowAction::make('reactivate', 'Reactivate')->icon('play')->variant('success')
                    ->visibleWhen(fn ($row) => in_array($row->status, [SellerStatus::Suspended, SellerStatus::Inactive, SellerStatus::Rejected], true)),
                RowAction::make('zone', 'Zone and hours')->icon('map-pin')->variant('secondary'),
                RowAction::make('commission', 'Commission override')->icon('percent')->variant('primary'),
                RowAction::make('revenue', 'Revenue & subscription')->icon('credit-card')->variant('primary'),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Store, owner, mobile, email or city…')
            ->emptyMessage('No seller applications yet.')
            ->exportAs('sellers');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'business_type' && ($type = BusinessType::tryFrom((string) $value)) !== null) {
            $query->ofBusinessType($type);

            return;
        }

        if ($key === 'visibility') {
            match ($value) {
                'live' => $query->trading(),
                'hidden' => $query->whereNotIn('sellers.id', Seller::query()->trading()->select('sellers.id')),
                default => null,
            };

            return;
        }

        if ($key === 'publish') {
            if ($value === 'waiting') {
                $query->awaitingPublishApproval();
            }

            return;
        }

        if ($key === 'subscription') {
            $value === 'running'
                ? $query->whereHas('subscriptions', fn (Builder $q) => $q->runningAt(now()))
                : $query->whereDoesntHave('subscriptions', fn (Builder $q) => $q->runningAt(now()));

            return;
        }

        if ($key !== 'kyc') {
            return;
        }

        // Pending means no documents at all, or at least one still unverified.
        $value === 'pending'
            ? $query->where(fn (Builder $q) => $q
                ->whereDoesntHave('documents', fn (Builder $d) => $d->asked())
                ->orWhereHas('documents', fn (Builder $d) => $d->asked()->whereNull('verified_at')))
            : $query->whereHas('documents', fn (Builder $d) => $d->asked())
                ->whereDoesntHave('documents', fn (Builder $d) => $d->asked()->whereNull('verified_at'));
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if (in_array($key, ['approve', 'reject', 'suspend', 'reactivate'], true)) {
            $this->redirectRoute('admin.seller.review', ['id' => $id, 'decide' => $key], navigate: true);

            return;
        }

        $route = match ($key) {
            'view' => 'admin.seller.review',
            'zone' => 'admin.seller.zone',
            'commission' => 'admin.seller.commission',
            'revenue' => 'admin.seller.revenue',
            default => null,
        };

        if ($route !== null) {
            $this->redirectRoute($route, ['id' => $id], navigate: true);
        }
    }
}
