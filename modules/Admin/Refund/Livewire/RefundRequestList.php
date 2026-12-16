<?php

declare(strict_types=1);

namespace Modules\Admin\Refund\Livewire;

use App\Enums\RefundReason;
use App\Enums\RefundRequestStatus;
use App\Enums\RefundRequestType;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Every customer refund / return request, opening on the ones waiting for a
 * decision. Deciding happens on the detail screen.
 *
 * Export only, no import — on purpose, like customer reviews: a refund request
 * typed into a spreadsheet is one no customer raised, and approving it would
 * move money.
 */
#[Layout('cuba.layouts.master')]
class RefundRequestList extends DataTable
{
    public function mount(): void
    {
        $this->filters += $this->openingFilters();

        parent::mount();
    }

    protected function openingFilters(): array
    {
        return ['status' => RefundRequestStatus::Pending->value];
    }

    protected function tableQuery(): Builder
    {
        return app(RefundRequestRepositoryContract::class)->adminQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Refund requests')
            ->columns([
                Column::text('order.order_number', 'Order')->searchable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('customer.name', 'Customer')->searchable(),
                Column::text('request_type', 'Type')->under('reason'),
                Column::text('reason', 'Reason'),
                Column::view('lines', 'Items', 'admin::refund.lines-cell')->notExportable(),
                Column::money('refund_figure_paise', 'Refund amount'),
                Column::money('order.grand_total_paise', 'Order total')->under('refund_figure_paise', 'of'),
                Column::money('approved_paise', 'Refunded')->under('refund_figure_paise', 'Refunded')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::dateTime('created_at', 'Raised')->sortable(),
                Column::text('note', 'Customer note')->exportOnly(),
                Column::text('decidedBy.name', 'Decided by')->exportOnly(),
                Column::dateTime('decided_at', 'Decided')->exportOnly(),
            ])
            ->filters([
                Filter::select('status', 'Status', RefundRequestStatus::options()),
                Filter::select('request_type', 'Type', RefundRequestType::options()),
                Filter::select('reason', 'Reason', RefundReason::options()),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::dateRange('created_at', 'Raised'),
            ])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Order number, store or customer…')
            ->emptyMessage('No refund request is waiting for a decision.')
            ->exportAs('refund-requests');
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.refund.show', ['id' => $id], navigate: true);
        }
    }
}
