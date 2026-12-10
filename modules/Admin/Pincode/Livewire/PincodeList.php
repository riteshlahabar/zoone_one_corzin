<?php

declare(strict_types=1);

namespace Modules\Admin\Pincode\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\PincodeRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * The India pincode master, read-only: pincode, city (district), state and
 * how many approved stores sell there. Nobody adds a pincode by hand any
 * more — `php artisan pincodes:import <csv>` loads the whole directory, and
 * sellers choose their coverage from it. No create, edit, delete or import.
 */
#[Layout('cuba.layouts.master')]
class PincodeList extends DataTable
{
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
                Column::number('sellers_count', 'Approved sellers')->sortable()->alignEnd(),
            ])
            ->filters([
                Filter::select('has_sellers', 'Has sellers', ['yes' => 'Has sellers', 'no' => 'No sellers'])->custom(),
            ])
            ->defaultSort('pincode', 'asc')
            ->searchPlaceholder('Pincode, city or state…')
            ->emptyMessage('No pincodes yet. Load the India list with php artisan pincodes:import <csv>.')
            ->exportAs('pincodes');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key !== 'has_sellers') {
            return;
        }

        if ($value === 'yes') {
            app(PincodeRepositoryContract::class)->onlyWithSellers($query);
        } elseif ($value === 'no') {
            $query->whereNot(fn (Builder $q) => app(PincodeRepositoryContract::class)->onlyWithSellers($q));
        }
    }
}
