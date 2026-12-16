<?php

declare(strict_types=1);

namespace Modules\Seller\Order\Livewire;

use App\Enums\OrderStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

/**
 * Orders this store has committed to and not yet delivered: accepted through
 * dispatched. This is the work-in-progress board, so status is a column and a
 * filter, and it polls too — a kitchen has this open beside the incoming tab.
 */
final class ActiveOrders extends OrderQueue
{
    protected function queueQuery(OrderRepositoryContract $orders, int $sellerId): Builder
    {
        return $orders->activeQuery($sellerId);
    }

    protected function queueConfig(): TableConfig
    {
        return TableConfig::make('Active orders')
            ->columns([
                ...$this->sharedColumns(),
                Column::badge('status', 'Stage')->wordedBy(fn (Order $order): string => $order->statusLabel())->sortable(),
                Column::dateTime('placed_at', 'Placed')->sortable(),
            ])
            ->filters([
                // Only the four stages this tab actually holds: offering
                // Delivered here would filter the screen down to nothing.
                Filter::select('status', 'Stage', $this->stageOptions()),
            ])
            ->rowActions([$this->openAction('Open')])
            ->defaultSort('placed_at')
            ->poll('5s')
            ->searchPlaceholder('Order number, customer or phone…')
            ->emptyMessage('Nothing in progress. Accept an incoming order and it moves here.')
            ->exportAs('active-orders');
    }

    /** @return array<string, string> */
    private function stageOptions(): array
    {
        $options = [];

        foreach (OrderStatus::cases() as $status) {
            if ($status->isLive()) {
                $options[$status->value] = $status->label();
            }
        }

        return $options;
    }
}
