<?php

declare(strict_types=1);

namespace Modules\Seller\Order\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\CurrentStore;

/**
 * The spine of the three order queues: Incoming, Active and Completed.
 *
 * They are three screens rather than one list with a status filter because
 * they are three different jobs — decide, work, look up — and each wants its
 * own columns, sort and refresh rate. What they share is the part that must
 * never vary: the query is scoped to the signed-in store, in the repository,
 * before this class ever sees it.
 */
#[Layout('cuba.layouts.master')]
abstract class OrderQueue extends DataTable
{
    /** The scoped query for this tab. Takes the store id, never an id from the URL. */
    abstract protected function queueQuery(OrderRepositoryContract $orders, int $sellerId): Builder;

    /** This tab's own title, columns and refresh rate, over the shared spine. */
    abstract protected function queueConfig(): TableConfig;

    protected function tableQuery(): Builder
    {
        return $this->queueQuery(
            app(OrderRepositoryContract::class),
            (int) app(CurrentStore::class)->orFail()->id,
        );
    }

    protected function tableConfig(): TableConfig
    {
        return $this->queueConfig();
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => $this->tableConfig()->title,
            'breadcrumbs' => [['label' => 'Orders'], ['label' => $this->tableConfig()->title]],
        ]);
    }

    /**
     * Columns every queue carries. A tab appends its own rather than restating
     * these, so the order number and customer read the same on all three.
     *
     * @return list<Column>
     */
    protected function sharedColumns(): array
    {
        return [
            Column::text('order_number', 'Order')->searchable()->sortable(),
            Column::text('customer.name', 'Customer')->searchable(),
            // The number typed at checkout first, the profile phone only as a
            // fallback (Order::contact_phone). Searched on the checkout column.
            Column::text('contact_phone', 'Phone')->searchableOn('delivery_phone'),
            Column::number('lines_count', 'Items'),
            Column::money('grand_total_paise', 'Total')->sortable(),
        ];
    }

    /** Opens the one screen where an order can actually be moved on. */
    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('seller.order.show', ['id' => $id], navigate: true);
        }
    }

    /** Every queue row opens the same detail screen; nothing is decided in a list. */
    protected function openAction(string $label): RowAction
    {
        return RowAction::view($label);
    }
}
