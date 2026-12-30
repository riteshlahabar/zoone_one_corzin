<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Livewire;

use App\Actions\Place\Data\PlaceData;
use App\Actions\Place\DeletePlaceAction;
use App\Actions\Place\SetPlaceActiveAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Place;
use App\Places\OpeningHoursText;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Support\TradingHours;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Place\Livewire\Concerns\ImportsPlaces;
use RuntimeException;

/** Admin → Nearby Places: the places shown on the storefront's /places beside the approved stores. */
#[Layout('cuba.layouts.master')]
final class PlaceList extends DataTable
{
    use ImportsPlaces;

    protected function tableQuery(): Builder
    {
        return app(PlaceRepositoryContract::class)->listQuery();
    }

    protected function tableConfig(): TableConfig
    {
        $catalog = app(CatalogRepositoryContract::class);

        return $this->withImport(TableConfig::make('Nearby places')
            ->columns([
                Column::text('id', 'ID')->exportOnly(),
                Column::view('photo', 'Photo', 'admin::place.thumb-cell')->notExportable(),
                Column::text('name', 'Name')->sortable()->searchable(),
                Column::text('category_name', 'Category')->sortable(),
                Column::text('subcategory_name', 'Subcategory')->under('category_name')->sortable(),
                // The two above are read by a subquery, which a search cannot filter on.
                Column::text('category.name', 'Category')->hidden()->searchable(),
                Column::text('subcategory.name', 'Subcategory')->hidden()->searchable(),
                Column::text('area', 'Area')->sortable()->searchable(),
                Column::text('city', 'City')->sortable()->searchable(),
                Column::text('pincode', 'Pincode')->sortable()->searchable(),
                Column::boolean('is_active', 'Active')->sortable(),
                ...$this->exportOnlyColumns(),
            ])
            ->filters([
                Filter::select('category_id', 'Category', $catalog->rootCategoryOptions())->searchable('category'),
                Filter::select('subcategory_id', 'Subcategory', $catalog->allSubcategoryOptions())->searchable('subcategory'),
                Filter::boolean('is_active', 'Active'),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::make('deactivate', 'Deactivate')->icon('pause')->variant('danger')
                    ->visibleWhen(fn (Place $place): bool => $place->is_active),
                RowAction::make('activate', 'Activate')->icon('play')->variant('success')
                    ->visibleWhen(fn (Place $place): bool => ! $place->is_active),
                RowAction::delete()->confirm('Delete this place?', 'Its photos are deleted and it leaves the storefront. Deactivate it instead to keep it.', 'Delete'),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Name, category, area, city or pincode…')
            ->emptyMessage('No places yet. Add one, or import a file.')
            ->createButton('New place', 'admin.place.create')
            ->exportAs('nearby-places'));
    }

    /** Headed in words the import accepts, so an exported file imports back. @return list<Column> */
    private function exportOnlyColumns(): array
    {
        $columns = array_map(fn (array $c): Column => Column::text(...$c)->exportOnly(), [
            ['short_description', 'Short description'], ['about', 'About'], ['price_range', 'Price range'], ['phone', 'Phone'],
            ['email', 'Email'], ['whatsapp', 'Whatsapp'], ['address_line', 'Address line'], ['landmark', 'Landmark'],
            ['district', 'District'], ['state', 'State'], ['lat', 'Latitude'], ['lng', 'Longitude'],
        ]);
        $columns[] = Column::text('facilities', 'Facilities')->exportOnly()
            ->wordedBy(fn (Place $place): string => implode(', ', $place->facilities ?? []));

        foreach (array_keys(PlaceData::DAYS) as $weekday) {
            $columns[] = Column::text('weeklyHours', TradingHours::DAY_NAMES[$weekday].' hours')->exportOnly()
                ->wordedBy(fn (Place $place): string => OpeningHoursText::on($place->weeklyHours, $weekday));
        }

        return $columns;
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $place = app(PlaceRepositoryContract::class)->find($id);

        if ($place === null) {
            session()->flash('error', 'That place no longer exists.');

            return;
        }

        if ($key === 'edit') {
            $this->redirectRoute('admin.place.edit', ['id' => $place->id], navigate: true);

            return;
        }

        try {
            if ($key === 'delete') {
                app(DeletePlaceAction::class)->handle($place);
                session()->flash('success', "\"{$place->name}\" was deleted.");

                return;
            }

            app(SetPlaceActiveAction::class)->handle($place, $key === 'activate');
            session()->flash('success', "\"{$place->name}\" is ".match (true) {
                $key !== 'activate' => 'inactive and hidden from the storefront.',
                ! $place->category->is_active => "active, but customers will not see it until its category \"{$place->category->name}\" is switched on.",
                default => 'active and shows on the storefront.',
            });
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        }
    }
}
