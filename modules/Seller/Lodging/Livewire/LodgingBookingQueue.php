<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire;

use App\Enums\LodgingBookingStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Lodging\LodgingBill;
use App\Models\LodgingBooking;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/** Lodging → Bookings: the lodge's bookings, newest first. Accept and Reject are on the detail screen. */
#[Layout('cuba.layouts.master')]
final class LodgingBookingQueue extends DataTable
{
    use Concerns\OpensLodgingStore;

    protected function tableQuery(): Builder
    {
        return app(LodgingBookingRepositoryContract::class)->sellerQuery($this->storeId());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Lodging bookings')
            ->columns([
                Column::text('reference', 'Booking')->sortable()->searchable(),
                Column::text('contact_name', 'Guest')->sortable()->searchable(),
                Column::text('contact_phone', 'Phone')->under('contact_name')->searchable(),
                Column::date('check_in', 'Check-in')->sortable(),
                Column::date('check_out', 'Check-out')->sortable(),
                Column::text('nights', 'Nights')->under('check_out')->wordedBy(fn (LodgingBooking $b): string => $b->nights.' '.str('night')->plural($b->nights)),
                Column::number('guests', 'Guests')->sortable(),
                Column::text('room_type_name', 'Room type')->sortable(),
                Column::text('room_titles', 'Rooms')->under('room_type_name')->clamp(),
                Column::text('total_paise', 'Payment')->sortable()->alignEnd()->wordedBy(fn (LodgingBooking $b): string => Money::fromPaise((int) $b->total_paise)->format()),
                Column::text('payments', 'Payment status')->under('total_paise')->wordedBy(fn (LodgingBooking $b): string => LodgingBill::of($b)->standing()),
                Column::badge('current_status', 'Status')->wordedBy(fn (LodgingBooking $b): string => $b->current_status->sellerLabel()),
            ])
            ->filters([
                Filter::select('status', 'Status', $this->statusOptions())->custom(),
                Filter::dateRange('check_in', 'Check-in'),
            ])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->searchPlaceholder('Booking, guest or phone…')
            ->emptyMessage('No lodging bookings here yet.')
            ->exportAs('lodging-bookings');
    }

    /** @return array<string, string> a booking not paid yet is never the lodge's, so it is no choice here */
    private function statusOptions(): array
    {
        $options = [];

        foreach (LodgingBookingStatus::cases() as $status) {
            if ($status !== LodgingBookingStatus::PendingPayment) {
                $options[$status->value] = $status->sellerLabel();
            }
        }

        return $options;
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        app(LodgingBookingRepositoryContract::class)->filterByStatus($query, (string) $value);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $this->redirectRoute('seller.lodging.show', ['id' => $id], navigate: true);
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Lodging bookings',
            'breadcrumbs' => [['label' => 'Lodging bookings']],
        ]);
    }
}
