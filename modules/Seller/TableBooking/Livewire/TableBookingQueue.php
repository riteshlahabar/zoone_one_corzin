<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire;

use App\Enums\TableBookingStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\TableBooking;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\TableBooking\TableBookingBill;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Table Bookings → Bookings: the restaurant's bookings, soonest first, opening
 * on those that are not over yet. Every move happens on the detail screen.
 */
#[Layout('cuba.layouts.master')]
final class TableBookingQueue extends DataTable
{
    use Concerns\OpensFoodStore;

    public function mount(): void
    {
        parent::mount();
        $this->filters += $this->openingFilters();
    }

    protected function openingFilters(): array
    {
        return ['status' => TableBookingRepositoryContract::OPEN];
    }

    protected function tableQuery(): Builder
    {
        return app(TableBookingRepositoryContract::class)->sellerQuery($this->storeId());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Table bookings')
            ->columns([
                Column::text('reference', 'Booking')->sortable()->searchable(),
                Column::text('contact_name', 'Guest')->sortable()->searchable(),
                Column::text('contact_phone', 'Phone')->under('contact_name')->searchable(),
                Column::dateTime('starts_at', 'Date and time')->sortable(),
                Column::number('guests', 'Guests')->sortable(),
                Column::text('table_label', 'Table'),
                Column::text('total_paise', 'Payment')->wordedBy(fn (TableBooking $b): string => TableBookingBill::of($b)->listLine())->clamp(),
                Column::text('note', 'Note')->clamp(),
                Column::badge('current_status', 'Status'),
            ])
            ->filters([
                Filter::select('status', 'Status', [TableBookingRepositoryContract::OPEN => 'Not over yet'] + $this->statusOptions())->custom(),
                Filter::dateRange('starts_at', 'Date'),
            ])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('starts_at')
            ->poll('10s')
            ->searchPlaceholder('Booking, guest or phone…')
            ->emptyMessage('No table bookings here yet.')
            ->exportAs('table-bookings');
    }

    /** @return array<string, string> a booking not paid yet is never the restaurant's, so it is no choice here */
    private function statusOptions(): array
    {
        return array_diff_key(TableBookingStatus::options(), [TableBookingStatus::PendingPayment->value => true]);
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        app(TableBookingRepositoryContract::class)->filterByStatus($query, (string) $value);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $this->redirectRoute('seller.table-booking.show', ['id' => $id], navigate: true);
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Table bookings',
            'breadcrumbs' => [['label' => 'Table bookings']],
        ]);
    }
}
