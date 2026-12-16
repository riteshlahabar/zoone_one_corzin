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
 * how many approved stores sell there. The admin adds nothing here: a pincode
 * a seller enters (store address or sales coverage) appears by itself, with no
 * map location until `php artisan pincodes:import <csv>` supplies it.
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
                Column::text('map_location', 'Map location'),
                Column::number('sellers_count', 'Approved sellers')->sortable()->alignEnd(),
            ])
            ->filters([
                Filter::select('has_sellers', 'Has sellers', ['yes' => 'Has sellers', 'no' => 'No sellers'])->custom(),
                Filter::select('map_location', 'Map location', ['yes' => 'On the map', 'no' => 'No map location yet'])->custom(),
            ])
            ->defaultSort('pincode', 'asc')
            ->searchPlaceholder('Pincode, city or state…')
            ->emptyMessage('No pincodes yet. A pincode appears here by itself when a seller adds a store or chooses a pincode to sell in.')
            ->exportAs('pincodes');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'map_location' && in_array($value, ['yes', 'no'], true)) {
            app(PincodeRepositoryContract::class)->onlyLocated($query, $value === 'yes');

            return;
        }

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
