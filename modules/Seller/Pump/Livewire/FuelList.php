<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire;

use App\Actions\Pump\SavePumpFuelAction;
use App\Enums\PumpDetail;
use App\Enums\PumpFuelType;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Models\PumpFuel;
use App\Pump\PumpFuelRules;
use App\Pump\PumpInput;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Throwable;

/** Petrol Pump → Fuel prices: one row per fuel. An import row of a fuel already there updates it. */
#[Layout('cuba.layouts.master')]
final class FuelList extends DataTable
{
    use Concerns\ListsPumpDetails;
    use WithCrudImport;

    protected function detail(): PumpDetail
    {
        return PumpDetail::Fuel;
    }

    protected function listRoute(): string
    {
        return 'seller.pump.fuels';
    }

    protected function wordedColumns(): array
    {
        return ['fuel' => PumpFuelType::options()];
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Fuel prices')
            ->columns([
                Column::text('fuel', 'Fuel')->sortable()->searchable(),
                Column::money('price_paise', 'Price')->sortable()->notExportable()
                    ->wordedBy(fn (PumpFuel $fuel): string => "{$fuel->price()->format()} / {$fuel->fuel->unit()}"),
                Column::money('price_paise', 'Price')->exportOnly(),
                Column::text('is_available', 'Availability')->sortable()
                    ->wordedBy(fn (PumpFuel $fuel): string => PumpInput::AVAILABILITY[(int) $fuel->is_available]),
                Column::dateTime('priced_at', 'Last price update')->sortable(),
                ...$this->statusColumns(),
            ])
            ->filters([
                Filter::select('is_available', 'Availability', PumpInput::AVAILABILITY),
                Filter::select('is_active', 'Status', ['1' => 'Active', '0' => 'Inactive']),
            ])
            ->rowActions($this->rowButtons('Customers will no longer see it. Switch it to Inactive instead to keep it.'))
            ->defaultSort('id', 'asc')
            ->searchPlaceholder('Fuel…')
            ->emptyMessage('No fuel prices yet. Add one so customers can see it.')
            ->createButton('Add fuel price', 'seller.pump.fuels.create')
            ->exportAs('fuel-prices')
            ->importable(['fuel', 'price', 'availability'])
            ->importSample(
                ['fuel' => 'Normal Petrol', 'price' => '104.21', 'availability' => 'Available'],
                ['fuel' => 'CNG', 'price' => '92.50', 'availability' => 'Not available'],
            )
            ->importNotes([
                'fuel' => 'A fuel that already has a price is updated.',
                'price' => 'For one litre; for CNG, one kilogram.',
            ]);
    }

    protected function importRules(): array
    {
        return PumpFuelRules::rules();
    }

    protected function importMessages(): array
    {
        return PumpFuelRules::messages();
    }

    protected function persistImportRows(array $rows): int
    {
        $owner = $this->owner();

        foreach ($rows as $index => $row) {
            try {
                $data = PumpFuelRules::data($row);
                app(SavePumpFuelAction::class)->handle($owner, $data, $this->tableQuery()->where('fuel', $data->fuel->value)->value('id'));
            } catch (Throwable $e) {
                throw ImportRefusal::atRow($index, $e);
            }
        }

        return count($rows);
    }

    public function render(): View
    {
        return $this->titled('Fuel prices');
    }
}
