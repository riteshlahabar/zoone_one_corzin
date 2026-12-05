<?php

declare(strict_types=1);

namespace Modules\Admin\Customer\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CustomerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Menu 9 — customer accounts.
 *
 * Finding an account, not deciding about one: blocking happens on the detail
 * screen, where the order history is in front of the operator. The same split
 * as the order console and the seller list, and for the same reason — a
 * decision taken from a row button is a decision taken without the evidence.
 *
 * No import. An account is created by the person it belongs to, through
 * registration; a customer typed in here would have no password they know.
 */
#[Layout('cuba.layouts.master')]
class CustomerList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(CustomerRepositoryContract::class)->listQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Customers')
            ->columns([
                Column::text('name', 'Name')->sortable()->searchable(),
                Column::text('email', 'Email')->sortable()->searchable(),
                Column::text('phone', 'Phone')->searchable(),
                Column::number('orders_count', 'Orders')->sortable(),
                Column::money('delivered_total_paise', 'Delivered spend')->sortable(),
                Column::boolean('is_active', 'Active')->sortable(),
                Column::date('created_at', 'Joined')->sortable(),
            ])
            ->filters([
                Filter::boolean('is_active', 'Active'),
                Filter::select('has_ordered', 'Orders', self::ORDERED)->custom()->placeholder('Any'),
                Filter::dateRange('created_at', 'Joined'),
            ])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Name, email or phone…')
            ->emptyMessage('No customer accounts yet. One appears here the moment somebody registers.')
            ->exportAs('customers');
    }

    /** @var array<string, string> */
    private const ORDERED = [
        'yes' => 'Has ordered',
        'no' => 'Never ordered',
    ];

    /**
     * A relation-existence question, which is not a column compare — and the
     * one an operator asks most, because an account that never ordered is
     * either a lapsed sign-up or a bot.
     */
    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key !== 'has_ordered') {
            return;
        }

        $value === 'yes'
            ? $query->whereHas('orders')
            : $query->whereDoesntHave('orders');
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.customer.show', ['id' => $id], navigate: true);
        }
    }
}
