<?php

declare(strict_types=1);

namespace Modules\Seller\Order\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

/**
 * Orders waiting on this store to accept or reject — the screen a seller
 * stares at all day, so it gets the poll and the oldest-first sort.
 *
 * It polls every 5 seconds rather than holding a socket open: shared hosting
 * cannot keep a long-running process, which is why there is no Reverb here.
 */
final class IncomingOrders extends OrderQueue
{
    protected function queueQuery(OrderRepositoryContract $orders, int $sellerId): Builder
    {
        return $orders->incomingQuery($sellerId);
    }

    protected function queueConfig(): TableConfig
    {
        return TableConfig::make('Incoming orders')
            ->columns([
                ...$this->sharedColumns(),
                Column::text('delivery_type', 'Fulfilment'),
                // Waiting time is what a seller actually judges the queue by.
                Column::dateTime('placed_at', 'Placed')->sortable(),
            ])
            ->rowActions([$this->openAction('Open')])
            ->defaultSort('placed_at')
            ->poll('5s')
            ->searchPlaceholder('Order number, customer or phone…')
            ->emptyMessage('No orders waiting. New ones appear here on their own.')
            ->exportAs('incoming-orders');
    }
}
