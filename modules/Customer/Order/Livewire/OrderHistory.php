<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * My Orders — the customer's own history.
 *
 * A list screen, so it is server-side paginated, sortable and exportable in
 * CSV (requirement 12.1); the sort whitelist and the export layout are one
 * TableConfig, reused from the shared CRUD kit. The rows come from
 * OrderRepository::historyQuery(Auth::id()), which is what makes a second
 * customer's order impossible to reach rather than merely hidden.
 *
 * It does not import: there is no sense in which a customer uploads orders,
 * and a button that posts rows into other people's stores is not a feature.
 */
#[Layout('customer::layouts.app')]
#[On('purchase-reviewed')]
#[Title('My Orders')]
final class OrderHistory extends Component
{
    use Concerns\ListsOwnOrders;
    use WithPagination;

    public function render(): View
    {
        $config = $this->historyConfig();

        return view('customer::order.history', [
            'orders' => $this->pagedOrders($config),
            'sorts' => $this->sortableColumns($config),
            'tabs' => self::TABS,
            'periods' => self::PERIODS,
        ]);
    }

    /**
     * The one declaration of what a history row is. Commission and payout are
     * absent on purpose: they are the marketplace's and the store's business,
     * never the customer's, so they are not in the grid and not in the file.
     */
    protected function historyConfig(): TableConfig
    {
        return TableConfig::make('My orders')
            ->columns([
                Column::text('order_number', 'Order')->sortable(),
                Column::dateTime('placed_at', 'Placed')->sortable(),
                Column::text('seller.store_name', 'Store'),
                Column::number('lines_count', 'Items'),
                Column::badge('status', 'Status')->wordedBy(fn (Order $order): string => $order->statusLabel())->sortable(),
                Column::money('grand_total_paise', 'Total paid')->sortable(),
                Column::money('refunded_paise', 'Refunded'),
            ])
            ->defaultSort('placed_at', 'desc')
            ->perPage($this->perPage)
            ->exportAs('my-orders');
    }
}
