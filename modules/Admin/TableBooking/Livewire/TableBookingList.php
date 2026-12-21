<?php

declare(strict_types=1);

namespace Modules\Admin\TableBooking\Livewire;

use App\Enums\TableBookingStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/** Orders → Table Bookings: every restaurant's table bookings. EnsureAdmin guards it, like the service bookings. */
#[Layout('cuba.layouts.master')]
final class TableBookingList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(TableBookingRepositoryContract::class)->listQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Table bookings')
            ->columns([
                Column::text('reference', 'Booking')->sortable()->searchable(),
                Column::text('seller.store_name', 'Restaurant')->searchable(),
                Column::text('contact_name', 'Guest')->sortable()->searchable(),
                Column::text('contact_phone', 'Phone')->under('contact_name')->searchable(),
                Column::dateTime('starts_at', 'Date and time')->sortable(),
                Column::number('guests', 'Guests')->sortable(),
                Column::text('table_label', 'Table'),
                Column::dateTime('created_at', 'Booked')->sortable(),
                Column::badge('current_status', 'Status'),
            ])
            ->filters([
                Filter::select('status', 'Status', TableBookingStatus::options())->custom(),
                Filter::select('seller_id', 'Restaurant', app(SellerRepositoryContract::class)->sellerOptions())->searchable('restaurant'),
                Filter::dateRange('starts_at', 'Date'),
            ])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Booking, restaurant, guest or phone…')
            ->emptyMessage('No table bookings yet.')
            ->exportAs('table-bookings');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        app(TableBookingRepositoryContract::class)->filterByStatus($query, (string) $value);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $this->redirectRoute('admin.table-booking.show', ['id' => $id], navigate: true);
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Table bookings',
            'breadcrumbs' => [['label' => 'Table bookings']],
        ]);
    }
}
