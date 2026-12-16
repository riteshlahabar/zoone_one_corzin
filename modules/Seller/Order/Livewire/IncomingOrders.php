<?php

declare(strict_types=1);

namespace Modules\Seller\Order\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\ReturnStreak;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Orders waiting on this store to accept or reject — the screen a seller
 * stares at all day, so it gets the poll and the oldest-first sort.
 *
 * It polls every 5 seconds rather than holding a socket open: shared hosting
 * cannot keep a long-running process, which is why there is no Reverb here.
 *
 * A customer with a long run of returns carries a notice here (ReturnStreak).
 * The seller still decides; accept and reject work as on any other order.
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
                ...$this->columnsWithReturnNotice(),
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

    /** One extra query for the whole page, not one per row. */
    protected function rows(TableConfig $config): LengthAwarePaginator
    {
        $rows = parent::rows($config);
        $streaks = app(ReturnStreak::class)->forCustomers(
            $rows->pluck('customer_id')->map(fn ($id): int => (int) $id)->unique()->values()->all(),
        );

        foreach ($rows as $order) {
            $order->setAttribute('return_notice', ReturnStreak::notice($streaks[(int) $order->customer_id]));
        }

        return $rows;
    }

    /**
     * The shared columns, with the customer's name drawn by a cell that has
     * room for the notice. The export keeps the plain name.
     *
     * @return list<Column>
     */
    private function columnsWithReturnNotice(): array
    {
        return array_map(
            fn (Column $column): Column => $column->key === 'customer.name'
                ? Column::view('customer.name', $column->label, 'seller-order::customer-cell')->searchable()
                : $column,
            $this->sharedColumns(),
        );
    }
}
