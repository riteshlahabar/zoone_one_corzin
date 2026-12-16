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
use App\Models\Order;
use App\Models\Payment;
use App\Repositories\Contracts\CatalogRepositoryContract;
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
                Column::text('checkout_reference', 'Checkout')->under('order_number')->searchable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('customer.name', 'Customer')->searchable(),
                Column::text('customer.phone', 'Phone')->under('customer.name')->searchable(),
                Column::number('lines_count', 'Items')->under('order_number', 'Items:'),
                Column::money('grand_total_paise', 'Customer paid')->sortable(),
                Column::money('refunded_paise', 'Refunded')->under('grand_total_paise', 'Refunded')->sortable(),
                Column::money('shown_commission_paise', 'Commission')->under('grand_total_paise', 'Commission')->sortable(),
                Column::badge('status', 'Stage')->wordedBy(fn (Order $order): string => $order->statusLabel())->sortable(),
                Column::text('delivery_type', 'Fulfilment')->under('status'),
                Column::dateTime('placed_at', 'Placed')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Stage', OrderStatus::options()),
                // Point 59: Product orders and Food orders are this list, filtered by the store's business type.
                Filter::select('business_type', 'Orders', ['product' => 'Product orders', 'food' => 'Food orders'])->custom(),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::select('delivery_type', 'Fulfilment', $this->fulfilmentOptions()),
                // Point 80: payment status and marketplace category.
                Filter::select('payment', 'Payment', [
                    'online_paid' => 'Paid online', 'online_unpaid' => 'Online — not paid', 'cod_due' => 'COD — to collect',
                    'cod_collected' => 'COD — collected', 'refunded' => 'Refunded',
                ])->custom(),
                Filter::select('category', 'Category', app(CatalogRepositoryContract::class)->rootCategoryOptions())->custom()->searchable('category'),
                Filter::dateRange('placed_at', 'Placed'),
                // The dashboard counts by creation, so an unpaid order is on both.
                Filter::dateRange('created_at', 'Created'),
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
        if ($key === 'payment') {
            $online = fn (Builder $p) => $p->where('gateway', '!=', Payment::COD);
            $cod = fn (Builder $p) => $p->where('gateway', Payment::COD);
            match ((string) $value) {
                'online_paid' => $query->whereHas('payments', fn (Builder $p) => $online($p)->where('status', 'paid')),
                'online_unpaid' => $query->where('status', OrderStatus::PendingPayment->value),
                'cod_due' => $query->whereHas('payments', fn (Builder $p) => $cod($p)->where('status', 'created')),
                'cod_collected' => $query->whereHas('payments', fn (Builder $p) => $cod($p)->where('status', 'paid')),
                // Whole, or for some returned products.
                'refunded' => $query->whereHas('payments', fn (Builder $p) => $p->whereNotNull('refunded_at')),
                default => null,
            };

            return;
        }

        if ($key === 'category' && (int) $value > 0) {
            $query->whereHas('lines.item.category', fn (Builder $c) => $c->where(fn (Builder $q) => $q->where('categories.parent_id', (int) $value)->orWhere('categories.id', (int) $value)));

            return;
        }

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
