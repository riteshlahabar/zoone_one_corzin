<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire;

use App\Actions\TableBooking\Data\DiningTableData;
use App\Actions\TableBooking\DeleteDiningTableAction;
use App\Actions\TableBooking\SaveDiningTableAction;
use App\Actions\TableBooking\SetDiningTableActiveAction;
use App\Enums\DiningArea;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Models\DiningTable;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Throwable;

/** Table Bookings → Tables: the open store's tables. An import row whose name exists updates that table. */
#[Layout('cuba.layouts.master')]
final class DiningTableList extends DataTable
{
    use Concerns\OpensFoodStore;
    use WithCrudImport;

    protected function tableQuery(): Builder
    {
        return app(DiningTableRepositoryContract::class)->queryForSeller($this->storeId());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Tables')
            ->columns([
                Column::text('name', 'Name')->sortable()->searchable(),
                Column::number('seats', 'Seats')->sortable(),
                Column::text('area', 'Area')->sortable(),
                Column::money('booking_charge_paise', 'Booking charge')->sortable(),
                Column::boolean('is_active', 'Active')->sortable(),
            ])
            ->filters([
                Filter::select('area', 'Area', DiningArea::options()),
                Filter::boolean('is_active', 'Active'),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::make('deactivate', 'Switch off')->icon('pause')->variant('danger')
                    ->visibleWhen(fn (DiningTable $table): bool => $table->is_active),
                RowAction::make('activate', 'Switch on')->icon('play')->variant('success')
                    ->visibleWhen(fn (DiningTable $table): bool => ! $table->is_active),
                RowAction::delete()->confirm('Delete this table?', 'A table with upcoming bookings cannot be deleted. Switch it off instead.', 'Delete'),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Table name or number…')
            ->emptyMessage('No tables yet. Add one so customers can book it.')
            ->createButton('Add table', 'seller.table-booking.tables.create')
            ->exportAs('dining-tables')
            ->importable(['name', 'seats', 'area', 'booking_charge_rupees', 'is_active'])
            ->importSample(
                ['name' => 'T1', 'seats' => '2', 'area' => 'Indoor', 'booking_charge_rupees' => '100', 'is_active' => 'yes'],
                ['name' => 'T2', 'seats' => '6', 'area' => 'Family', 'booking_charge_rupees' => '0', 'is_active' => 'yes'],
            )
            ->importNotes([
                'name' => 'A table whose name already exists is updated.',
                'area' => implode(', ', DiningArea::options()).'.',
                'booking_charge_rupees' => 'Rupees to book the table "table only", such as 100. 0 = free.',
                'is_active' => 'Blank leaves an existing table as it is; a new one is active.',
            ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $table = app(DiningTableRepositoryContract::class)->findForSeller($id, $this->storeId()) ?? abort(404);

        match ($key) {
            'edit' => $this->redirectRoute('seller.table-booking.tables.edit', ['id' => $table->id], navigate: true),
            'activate', 'deactivate' => $this->switchTable($table, $key === 'activate'),
            'delete' => $this->deleteTable($table),
            default => null,
        };
    }

    private function switchTable(DiningTable $table, bool $active): void
    {
        app(SetDiningTableActiveAction::class)->handle($table, $active);
        session()->flash('success', "Table \"{$table->name}\" is ".($active
            ? 'on: customers can book it.'
            : 'off: it takes no new bookings. Bookings it already has stay.'));
    }

    private function deleteTable(DiningTable $table): void
    {
        try {
            app(DeleteDiningTableAction::class)->handle($table);
            session()->flash('success', "Table \"{$table->name}\" was deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    protected function importRules(): array
    {
        return DiningTableRules::rules() + ['is_active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE']];
    }

    protected function importMessages(): array
    {
        return DiningTableRules::messages() + ['is_active.in' => 'Active must be yes or no.'];
    }

    protected function persistImportRows(array $rows): int
    {
        $save = app(SaveDiningTableAction::class);
        $storeId = $this->storeId();

        foreach ($rows as $index => $row) {
            $name = trim((string) $row['name']);
            $existing = app(DiningTableRepositoryContract::class)->findByName($name, $storeId);
            $active = strtolower(trim((string) ($row['is_active'] ?? '')));

            try {
                $save->handle($storeId, new DiningTableData(
                    $name,
                    (int) $row['seats'],
                    DiningArea::fromInput((string) $row['area']) ?? DiningArea::Indoor,
                    $active === '' ? ($existing->is_active ?? true) : in_array($active, ['1', 'yes', 'true'], true),
                    DiningTableRules::chargePaise($row['booking_charge_rupees']),
                ), $existing);
            } catch (Throwable $e) {
                throw ImportRefusal::atRow($index, $e);
            }
        }

        return count($rows);
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Tables',
            'breadcrumbs' => [['label' => 'Table bookings', 'route' => 'seller.table-booking.index'], ['label' => 'Tables']],
        ]);
    }
}
