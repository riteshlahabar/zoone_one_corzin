<?php

declare(strict_types=1);

namespace Modules\Seller\Order\Livewire;

use App\Enums\OrderStatus;
use App\Enums\StaffPermission;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Modules\Seller\Access\PanelGate;

/**
 * Finished orders, however they finished: delivered, rejected, cancelled or
 * refunded. A history screen rather than a queue, so it is newest first, does
 * not poll, and carries the payout column — this is where a seller checks what
 * an order actually earned.
 */
final class CompletedOrders extends OrderQueue
{
    protected function queueQuery(OrderRepositoryContract $orders, int $sellerId): Builder
    {
        return $orders->settledQuery($sellerId);
    }

    protected function queueConfig(): TableConfig
    {
        return TableConfig::make('Completed orders')
            ->columns([
                ...$this->sharedColumns(),
                Column::badge('status', 'Outcome')->sortable(),
                Column::money('refunded_paise', 'Refunded')->sortable(),
                // Earnings is a permission of its own, on screen and in the file.
                ...(app(PanelGate::class)->may(StaffPermission::Earnings) ? [
                    Column::money('net_commission_paise', 'Commission')->sortable(),
                    Column::money('net_payout_paise', 'Your earnings')->sortable(),
                ] : []),
                Column::dateTime('delivered_at', 'Delivered')->sortable(),
            ])
            ->filters([
                // Both the query and this filter read OrderStatus::isSettled(),
                // so the filter cannot offer an outcome the tab does not hold.
                Filter::select('status', 'Outcome', OrderStatus::settledOptions()),
                Filter::dateRange('placed_at', 'Placed'),
            ])
            ->rowActions([$this->openAction('View')])
            ->defaultSort('placed_at', 'desc')
            ->searchPlaceholder('Order number, customer or phone…')
            ->emptyMessage('No finished orders yet.')
            ->exportAs('completed-orders');
    }
}
