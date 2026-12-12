<?php

declare(strict_types=1);

namespace Modules\Admin\Order\Livewire;

use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Menu 7 — every order across every store, with the filters an operator
 * actually works by: stage, store, fulfilment and the day it was placed.
 *
 * Unlike the seller's three queues this is one list, because admin's job here
 * is to find a named order rather than to work a pipeline. Admin takes no
 * decision on an order anywhere (decision 05-12); the detail screen is
 * read-only too.
 */
#[Layout('cuba.layouts.master')]
class OrderList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(OrderRepositoryContract::class)->query();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Orders')
            ->columns([
                Column::text('order_number', 'Order')->sortable()->searchable(),
                Column::text('seller.store_name', 'Store')->searchable(),
                Column::text('customer.name', 'Customer')->searchable(),
                Column::text('customer.phone', 'Phone')->searchable(),
                Column::number('lines_count', 'Items'),
                Column::money('grand_total_paise', 'Customer paid')->sortable(),
                Column::money('commission_total_paise', 'Commission')->sortable(),
                Column::badge('status', 'Stage')->sortable(),
                Column::text('delivery_type', 'Fulfilment'),
                Column::dateTime('placed_at', 'Placed')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Stage', OrderStatus::options()),
                // Point 59: Product orders and Food orders are this list, filtered by the store's business type.
                Filter::select('business_type', 'Orders', ['product' => 'Product orders', 'food' => 'Food orders'])->custom(),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::select('delivery_type', 'Fulfilment', $this->fulfilmentOptions()),
                Filter::dateRange('placed_at', 'Placed'),
            ])
            ->rowActions([RowAction::view('Open')])
            // Newest first by id, not by placed_at: an order that never reached
            // placed has no placed_at, and sorting on it would bury exactly
            // the rows an operator is being asked about on the phone.
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Order number, store, customer or phone…')
            ->emptyMessage('No orders yet. The first one appears here the moment a customer places it.')
            ->exportAs('orders');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        $type = BusinessType::tryFrom((string) $value);

        if ($key === 'business_type' && in_array($type, [BusinessType::Product, BusinessType::Food], true)) {
            $query->whereHas('seller', fn (Builder $seller) => $seller->ofBusinessType($type));
        }
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.order.show', ['id' => $id], navigate: true);
        }
    }

    /**
     * The two an order can actually carry. DeliveryType::Both is a store
     * setting — checkout refuses it — so offering it here would be a filter
     * that always returns nothing.
     *
     * @return array<string, string>
     */
    private function fulfilmentOptions(): array
    {
        return [
            DeliveryType::Seller->value => DeliveryType::Seller->label(),
            DeliveryType::Pickup->value => DeliveryType::Pickup->label(),
        ];
    }
}
