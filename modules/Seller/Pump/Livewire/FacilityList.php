<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire;

use App\Actions\Pump\SavePumpFacilityAction;
use App\Enums\PumpDetail;
use App\Enums\PumpFacilityStatus;
use App\Enums\PumpFacilityType;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Pump\PumpFacilityRules;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Throwable;

/** Petrol Pump → Facilities: one row per facility. An import row of a facility already there updates it. */
#[Layout('cuba.layouts.master')]
final class FacilityList extends DataTable
{
    use Concerns\ListsPumpDetails;
    use WithCrudImport;

    protected function detail(): PumpDetail
    {
        return PumpDetail::Facility;
    }

    protected function listRoute(): string
    {
        return 'seller.pump.facilities';
    }

    protected function wordedColumns(): array
    {
        return ['facility' => PumpFacilityType::options()];
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Facilities')
            ->columns([
                Column::text('facility', 'Facility')->sortable()->searchable(),
                Column::badge('status', 'Availability')->sortable(),
                ...$this->statusColumns(),
            ])
            ->filters([
                Filter::select('status', 'Availability', PumpFacilityStatus::options()),
                Filter::select('is_active', 'Status', ['1' => 'Active', '0' => 'Inactive']),
            ])
            ->rowActions($this->rowButtons('Customers will no longer see it. Switch it to Inactive instead to keep it.'))
            ->defaultSort('id', 'asc')
            ->searchPlaceholder('Facility…')
            ->emptyMessage('No facilities yet. Add one so customers can see it.')
            ->createButton('Add facility', 'seller.pump.facilities.create')
            ->exportAs('facilities')
            ->importable(['facility', 'availability'])
            ->importSample(
                ['facility' => 'Washroom', 'availability' => 'Available'],
                ['facility' => 'Free Air', 'availability' => 'Temporarily closed'],
            )
            ->importNotes(['facility' => 'A facility that is already listed is updated.']);
    }

    protected function importRules(): array
    {
        return PumpFacilityRules::rules();
    }

    protected function importMessages(): array
    {
        return PumpFacilityRules::messages();
    }

    protected function persistImportRows(array $rows): int
    {
        $owner = $this->owner();

        foreach ($rows as $index => $row) {
            try {
                $data = PumpFacilityRules::data($row);
                app(SavePumpFacilityAction::class)->handle($owner, $data, $this->tableQuery()->where('facility', $data->facility->value)->value('id'));
            } catch (Throwable $e) {
                throw ImportRefusal::atRow($index, $e);
            }
        }

        return count($rows);
    }

    public function render(): View
    {
        return $this->titled('Facilities');
    }
}
