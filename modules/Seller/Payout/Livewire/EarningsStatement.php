<?php

declare(strict_types=1);

namespace Modules\Seller\Payout\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Shell\CurrentStore;

/**
 * The order-by-order statement behind the summary tiles: one row per delivered
 * order, with what it sold for, what ZooneOne kept and what the store earned.
 *
 * It is a list rather than a second set of totals because this is the screen a
 * seller reconciles against — filter a month, export it, and every rupee in
 * the summary is accounted for by a row here.
 *
 * Read-only, and scoped in the repository: earningsQuery() takes the store id
 * from the session, so the statement cannot be widened to another store's
 * orders by anything arriving from the browser. No import — these rows are
 * what the marketplace recorded, not something a store may type in.
 */
#[Layout('cuba.layouts.master')]
final class EarningsStatement extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(OrderRepositoryContract::class)
            ->earningsQuery((int) app(CurrentStore::class)->orFail()->id);
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Earnings statement')
            ->columns([
                Column::text('order_number', 'Order')->searchable()->sortable(),
                Column::dateTime('delivered_at', 'Delivered')->sortable(),
                Column::text('customer.name', 'Customer')->searchable(),
                Column::number('lines_count', 'Items'),
                Column::money('items_total_paise', 'Sale')->sortable(),
                Column::money('discount_paise', 'Your coupon')->sortable(),
                Column::money('refunded_paise', 'Refunded')->sortable(),
                Column::money('net_commission_paise', 'Commission')->sortable(),
                Column::money('net_payout_paise', 'You earned')->sortable(),
            ])
            ->filters([
                // The window a seller actually reconciles: a calendar month,
                // read in IST by Filter::dateRange().
                Filter::dateRange('delivered_at', 'Delivered'),
            ])
            ->rowActions(app(PanelGate::class)->mayOpen('seller.order.show') ? [RowAction::view('View order')] : [])
            ->defaultSort('delivered_at', 'desc')
            ->searchPlaceholder('Order number or customer…')
            ->emptyMessage('No delivered orders yet. Completed service bookings are in the Summary and the Wallet.')
            ->exportAs('earnings-statement');
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Earnings statement',
            'breadcrumbs' => [['label' => 'Earnings'], ['label' => 'Statement']],
        ]);
    }

    /** The statement explains a figure; the order screen is where it is read. */
    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('seller.order.show', ['id' => $id], navigate: true);
        }
    }
}
