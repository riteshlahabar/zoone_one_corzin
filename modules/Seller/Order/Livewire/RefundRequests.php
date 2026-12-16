<?php

declare(strict_types=1);

namespace Modules\Seller\Order\Livewire;

use App\Enums\RefundReason;
use App\Enums\RefundRequestStatus;
use App\Enums\RefundRequestType;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\CurrentStore;

/**
 * Refund / return requests customers raised on this store's orders. Read-only:
 * the marketplace admin decides. The query is scoped to the signed-in store in
 * the repository, and a row id from the client is re-scoped before use.
 *
 * Export only — a seller importing customer refund requests is not a feature.
 */
#[Layout('cuba.layouts.master')]
final class RefundRequests extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(RefundRequestRepositoryContract::class)->sellerQuery($this->storeId());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Refund requests')
            ->columns([
                Column::text('order.order_number', 'Order')->searchable(),
                Column::text('customer.name', 'Customer')->under('order.order_number')->searchable(),
                Column::text('request_type', 'Type')->under('reason'),
                Column::text('reason', 'Reason'),
                Column::view('lines', 'Items', 'seller-order::refund-lines-cell')->notExportable(),
                Column::text('note', 'Customer note')->under('reason')->searchable(),
                Column::view('photo_path', 'Photo', 'seller-order::refund-photo-cell')->notExportable(),
                Column::money('refund_figure_paise', 'Refund amount'),
                Column::money('order.grand_total_paise', 'Order total')->under('refund_figure_paise', 'of'),
                Column::money('approved_paise', 'Refunded')->under('refund_figure_paise', 'Refunded')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::dateTime('created_at', 'Raised')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', RefundRequestStatus::options()),
                Filter::select('request_type', 'Type', RefundRequestType::options()),
                Filter::select('reason', 'Reason', RefundReason::options()),
                Filter::dateRange('created_at', 'Raised'),
            ])
            ->rowActions([RowAction::view('Open order')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Order number, customer or note…')
            ->emptyMessage('No refund requests on your orders.')
            ->exportAs('refund-requests');
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Refund requests',
            'breadcrumbs' => [['label' => 'Orders'], ['label' => 'Refund requests']],
        ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $request = app(RefundRequestRepositoryContract::class)->findForSeller($id, $this->storeId());

        if ($key === 'view' && $request !== null) {
            $this->redirectRoute('seller.order.show', ['id' => $request->order_id], navigate: true);
        }
    }

    private function storeId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }
}
