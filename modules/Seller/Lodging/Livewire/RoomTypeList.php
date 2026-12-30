<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire;

use App\Actions\Lodging\DeleteRoomTypeAction;
use App\Actions\Lodging\SetRoomTypeActiveAction;
use App\Exceptions\DeleteBlockedException;
use App\Exceptions\LodgingRefusedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\LodgingRoom;
use App\Models\LodgingRoomType;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;

/** Lodging → Room types: the open store's room types. An import row whose name exists updates that type. */
#[Layout('cuba.layouts.master')]
final class RoomTypeList extends DataTable
{
    use Concerns\ImportsRoomTypes;
    use Concerns\OpensLodgingStore;
    use StaysOnItsStore;

    protected function tableQuery(): Builder
    {
        // The rooms' photos stand for the type, and their names go in the export file.
        return app(LodgingRoomTypeRepositoryContract::class)->queryForSeller($this->storeId())->with('rooms');
    }

    protected function tableConfig(): TableConfig
    {
        return $this->withImport(TableConfig::make('Room types')
            ->columns([
                Column::view('cover_photo', 'Photo', 'seller-lodging::types.photo-cell')->notExportable(),
                Column::text('name', 'Room type')->sortable()->searchable(),
                Column::text('photos', 'Photos')->under('name')->notExportable()
                    ->wordedBy($this->photoCount(...)),
                Column::money('price_per_night_paise', 'Price per night')->sortable(),
                Column::number('max_guests', 'Guests')->sortable(),
                Column::number('rooms_count', 'Rooms')->sortable()->notExportable(),
                Column::text('rooms', 'Rooms')->exportOnly()
                    ->wordedBy(fn (LodgingRoomType $type): string => $type->rooms
                        ->map(fn (LodgingRoom $room): string => $room->name)->sort(SORT_NATURAL | SORT_FLAG_CASE)->implode(', ')),
                Column::view('active_switch', 'Status', 'seller-lodging::types.active-cell')->sortable('is_active')->notExportable(),
                Column::text('is_active', 'Status')->exportOnly()
                    ->wordedBy(fn (LodgingRoomType $type): string => $type->is_active ? 'Active' : 'Inactive'),
            ])
            ->filters([
                Filter::select('is_active', 'Status', ['1' => 'Active', '0' => 'Inactive']),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm('Delete this room type?', 'A room type with a booking or a walk-in guest cannot be deleted. Switch it to Inactive instead.', 'Delete'),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Room type name…')
            ->emptyMessage('No room types yet. Add one so customers can book it.')
            ->createButton('Add room type', 'seller.lodging.types.create')
            ->exportAs('room-types'));
    }

    /** The photos of its rooms, or those of the type while no room has any. */
    private function photoCount(LodgingRoomType $type): string
    {
        $count = $type->rooms->sum(fn (LodgingRoom $room): int => count($room->photos ?? [])) ?: count($type->photos ?? []);

        return $count.' '.str('photo')->plural($count);
    }

    /** The Active switch in the row. */
    public function setActive(int $id, bool $active, SetRoomTypeActiveAction $set): void
    {
        try {
            $type = $set->handle($this->storeId(), $id, $active);
        } catch (LodgingRefusedException $e) {
            $this->notice = ['variant' => 'danger', 'text' => $e->getMessage()];

            return;
        }

        $this->notice = ['variant' => 'success', 'text' => "\"{$type->name}\" is ".($active
            ? 'Active: customers can book it.'
            : 'Inactive: it takes no new bookings. Bookings it already has stay.')];
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $type = app(LodgingRoomTypeRepositoryContract::class)->findForSeller($id, $this->storeId()) ?? abort(404);

        match ($key) {
            'edit' => $this->redirectRoute('seller.lodging.types.edit', ['id' => $type->id], navigate: true),
            'delete' => $this->deleteType($type),
            default => null,
        };
    }

    private function deleteType(LodgingRoomType $type): void
    {
        try {
            app(DeleteRoomTypeAction::class)->handle($this->storeId(), (int) $type->id);
            session()->flash('success', "Room type \"{$type->name}\" was deleted.");
        } catch (DeleteBlockedException|LodgingRefusedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Room types',
            'breadcrumbs' => [['label' => 'Lodging bookings', 'route' => 'seller.lodging.index'], ['label' => 'Room types']],
        ]);
    }
}
