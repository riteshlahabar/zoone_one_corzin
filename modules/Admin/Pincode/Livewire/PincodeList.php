<?php

declare(strict_types=1);

namespace Modules\Admin\Pincode\Livewire;

use App\Actions\Pincode\SavePincodeAction;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\PincodeRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * The pincodes a store or customer address can be placed at. A seller whose
 * pincode is missing here cannot register, so this is where an admin adds it
 * — one at a time, or by importing the India pincode directory (5000 rows per
 * file; split by state, or use `php artisan pincodes:import` for one file).
 */
#[Layout('cuba.layouts.master')]
class PincodeList extends DataTable
{
    use WithCrudImport;

    protected function tableQuery(): Builder
    {
        return app(PincodeRepositoryContract::class)->listQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Pincodes')
            ->columns([
                Column::text('pincode', 'Pincode')->sortable()->searchable(),
                Column::text('city', 'City / district')->sortable()->searchable(),
                Column::text('state', 'State')->sortable()->searchable(),
                Column::number('lat', 'Latitude'),
                Column::number('lng', 'Longitude'),
            ])
            ->rowActions([RowAction::edit()])
            ->defaultSort('pincode', 'asc')
            ->searchPlaceholder('Pincode, city or state…')
            ->emptyMessage('No pincodes yet. Add one or import the India pincode file.')
            ->createButton('Add pincode', 'admin.pincode.create')
            ->exportAs('pincodes')
            ->importable(['pincode', 'lat', 'lng', 'city', 'state']);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'edit') {
            $this->redirectRoute('admin.pincode.edit', ['pincode' => $id], navigate: true);
        }
    }

    protected function importRules(): array
    {
        return PincodeRules::rules();
    }

    protected function importMessages(): array
    {
        return PincodeRules::messages();
    }

    /** An existing pincode is updated, so a file can be exported, fixed and re-imported. */
    protected function persistImportRows(array $rows): int
    {
        $save = app(SavePincodeAction::class);

        foreach ($rows as $row) {
            $save->handle((string) $row['pincode'], (float) $row['lat'], (float) $row['lng'], (string) $row['city'], (string) $row['state']);
        }

        return count($rows);
    }
}
