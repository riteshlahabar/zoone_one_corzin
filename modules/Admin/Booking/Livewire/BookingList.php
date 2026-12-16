<?php

declare(strict_types=1);

namespace Modules\Admin\Booking\Livewire;

use App\Enums\BookingStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Booking;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Point 80 / requirement 13.1: admin monitors every service booking —
 * status, store, category, payment — and exports them as CSV.
 */
#[Layout('cuba.layouts.master')]
class BookingList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(BookingRepositoryContract::class)->reportQuery()->with('customer:id,name,phone');
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Service bookings')
            ->columns([
                Column::text('reference', 'Booking')->sortable()->searchable(),
                Column::text('service_name', 'Service')->clamp()->searchable(),
                Column::text('seller.store_name', 'Provider')->under('service_name')->searchable(),
                Column::text('customer.name', 'Customer')->searchable(),
                Column::dateTime('starts_at', 'Scheduled')->sortable(),
                Column::text('total_label', 'Total')->sortable('total_paise')->alignEnd(),
                Column::money('shown_commission_paise', 'Commission')->under('total_label', 'Commission')->sortable(),
                Column::text('payment_label', 'Payment')->under('status'),
                Column::badge('status', 'Status')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', BookingStatus::options()),
                Filter::select('seller_id', 'Provider', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::select('payment_method', 'Payment', [Booking::PAY_ONLINE => 'Online', Booking::PAY_AFTER_SERVICE => 'After service']),
                Filter::select('category', 'Category', app(CatalogRepositoryContract::class)->rootCategoryOptions())->custom()->searchable('category'),
                Filter::dateRange('starts_at', 'Scheduled'),
                Filter::dateRange('created_at', 'Booked'),
            ])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Reference, service, provider or customer…')
            ->emptyMessage('No bookings yet.')
            ->exportAs('bookings');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'category' && (int) $value > 0) {
            $query->whereHas('service.category', fn (Builder $c) => $c->where(fn (Builder $q) => $q
                ->where('categories.parent_id', (int) $value)->orWhere('categories.id', (int) $value)));
        }
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.booking.show', ['id' => $id], navigate: true);
        }
    }
}
