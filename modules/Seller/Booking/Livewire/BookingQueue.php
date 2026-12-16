<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\BookingRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\CurrentStore;

/**
 * The provider's bookings, one table with a stage filter (incoming by
 * default). The query is scoped to the signed-in store in the repository;
 * every move happens on the detail screen.
 */
#[Layout('cuba.layouts.master')]
final class BookingQueue extends DataTable
{
    public const STAGES = [
        'incoming' => 'Waiting for you',
        'upcoming' => 'Confirmed',
        'active' => 'In progress',
        'completed' => 'Completed',
        'closed' => 'Declined or cancelled',
        'all' => 'All bookings',
    ];

    public function mount(): void
    {
        parent::mount();
        $this->filters += $this->openingFilters();
    }

    protected function openingFilters(): array
    {
        return ['stage' => 'incoming'];
    }

    protected function tableQuery(): Builder
    {
        $stage = (string) ($this->filters['stage'] ?? 'incoming');

        return app(BookingRepositoryContract::class)->sellerQuery(
            (int) app(CurrentStore::class)->orFail()->id,
            array_key_exists($stage, self::STAGES) ? $stage : 'incoming',
        );
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Bookings')
            ->columns([
                Column::text('reference', 'Reference')->searchable()->sortable(),
                Column::text('customer.name', 'Customer')->searchable(),
                Column::text('contact_phone', 'Phone')->under('customer.name')->searchable(),
                Column::text('service_name', 'Service')->clamp()->searchable()->sortable(),
                Column::text('package_name', 'Package')->under('service_name'),
                Column::dateTime('starts_at', 'Starts')->sortable(),
                Column::badge('location', 'Where')->under('starts_at'),
                Column::text('total_label', 'Total')->sortable('total_paise')->alignEnd(),
                Column::badge('status', 'Status'),
            ])
            ->filters([Filter::select('stage', 'Stage', self::STAGES)->custom()])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('starts_at')
            ->poll('10s')
            ->searchPlaceholder('Reference, customer, phone or service…')
            ->emptyMessage('No bookings here yet.')
            ->exportAs('bookings');
    }

    /** The stage is applied in tableQuery(), through the repository. */
    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void {}

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('seller.booking.show', ['id' => $id], navigate: true);
        }
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Bookings',
            'breadcrumbs' => [['label' => 'Bookings']],
        ]);
    }
}
