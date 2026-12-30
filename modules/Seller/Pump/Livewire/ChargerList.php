<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire;

use App\Actions\Pump\SavePumpChargerAction;
use App\Enums\PumpChargerType;
use App\Enums\PumpDetail;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Models\PumpCharger;
use App\Pump\PumpChargerRules;
use App\Pump\PumpInput;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Throwable;

/** Petrol Pump → EV chargers. An import row with the ID of a charger updates it; one without adds a charger. */
#[Layout('cuba.layouts.master')]
final class ChargerList extends DataTable
{
    use Concerns\ListsPumpDetails;
    use WithCrudImport;

    protected function detail(): PumpDetail
    {
        return PumpDetail::Charger;
    }

    protected function listRoute(): string
    {
        return 'seller.pump.chargers';
    }

    protected function wordedColumns(): array
    {
        return ['type' => PumpChargerType::options()];
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('EV chargers')
            ->columns([
                Column::text('id', 'ID')->exportOnly(),
                Column::text('type', 'Type')->sortable()->searchable(),
                Column::text('power_kw', 'Power kW')->sortable()->searchable()->wordedBy(fn (PumpCharger $charger): string => $charger->power()),
                Column::text('connector', 'Connector')->sortable()->searchable(),
                Column::text('typical_use', 'Typical use')->sortable()->searchable(),
                Column::text('is_available', 'Availability')->sortable()
                    ->wordedBy(fn (PumpCharger $charger): string => PumpInput::AVAILABILITY[(int) $charger->is_available]),
                ...$this->statusColumns(),
            ])
            ->filters([
                Filter::select('type', 'Type', PumpChargerType::options()),
                Filter::select('is_available', 'Availability', PumpInput::AVAILABILITY),
                Filter::select('is_active', 'Status', ['1' => 'Active', '0' => 'Inactive']),
            ])
            ->rowActions($this->rowButtons('Customers will no longer see it. Switch it to Inactive instead to keep it.'))
            ->defaultSort('id', 'asc')
            ->searchPlaceholder('Type, power, connector or use…')
            ->emptyMessage('No EV chargers yet. Add one so customers can see it.')
            ->createButton('Add EV charger', 'seller.pump.chargers.create')
            ->exportAs('ev-chargers')
            ->importable(['type', 'power_kw', 'connector', 'typical_use', 'availability'], optional: ['id'])
            ->importSample(
                ['type' => 'AC', 'power_kw' => '7.4', 'connector' => 'Type 2', 'typical_use' => 'Overnight charging', 'availability' => 'Available'],
                ['type' => 'DC fast', 'power_kw' => '60', 'connector' => 'CCS2', 'typical_use' => 'Quick top-up', 'availability' => 'Available'],
            )
            ->importNotes(['type' => 'A row adds a charger. To update one, keep its ID from the export.']);
    }

    protected function importRules(): array
    {
        return [...PumpChargerRules::rules(), 'id' => ['nullable', 'integer', 'min:1']];
    }

    protected function importMessages(): array
    {
        return PumpChargerRules::messages();
    }

    protected function persistImportRows(array $rows): int
    {
        $owner = $this->owner();

        foreach ($rows as $index => $row) {
            try {
                $id = (int) ($row['id'] ?? 0);
                app(SavePumpChargerAction::class)->handle($owner, PumpChargerRules::data($row), $id > 0 ? $id : null);
            } catch (Throwable $e) {
                throw ImportRefusal::atRow($index, $e);
            }
        }

        return count($rows);
    }

    public function render(): View
    {
        return $this->titled('EV chargers');
    }
}
