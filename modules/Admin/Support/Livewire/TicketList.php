<?php

declare(strict_types=1);

namespace Modules\Admin\Support\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\SupportTicket;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/** Requirement 10.4: admin handles support tickets. */
#[Layout('cuba.layouts.master')]
class TicketList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return SupportTicket::query()->with(['user:id,name,email', 'seller:id,seller_account_id,is_published,store_name']);
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Support tickets')
            ->columns([
                Column::text('reference', 'Ticket')->sortable()->searchable(),
                Column::text('subject', 'Subject')->searchable(),
                Column::text('raised_as_label', 'From'),
                Column::text('user.name', 'Name')->searchable(),
                Column::text('seller.store_name', 'Store')->clamp(),
                Column::text('status_text', 'Status')->sortable('status'),
                Column::dateTime('updated_at', 'Updated')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', SupportTicket::STATUSES),
                Filter::select('raised_as', 'From', ['customer' => 'Customers', 'seller' => 'Sellers']),
            ])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('updated_at', 'desc')
            ->emptyMessage('No support tickets.')
            ->exportAs('support-tickets');
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.support.show', ['id' => $id], navigate: true);
        }
    }
}
