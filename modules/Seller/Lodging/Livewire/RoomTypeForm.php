<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire;

use App\Actions\Lodging\Data\RoomTypeData;
use App\Actions\Lodging\SaveRoomTypeAction;
use App\Exceptions\LodgingRefusedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Seller;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemPhotos;
use Modules\Seller\Catalog\Livewire\Concerns\ReturnsToList;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\Concerns\UsesStoreWords;
use Modules\Seller\Shell\CurrentStore;

/**
 * Adds or edits one room type of the open store: name, price per night,
 * guests, its rooms by name and its photos. Another store's id is a 404.
 */
#[Layout('cuba.layouts.master')]
final class RoomTypeForm extends ResourceForm
{
    use Concerns\NamesRooms;
    use Concerns\OpensLodgingStore;
    use HandlesItemPhotos, ReturnsToList, StaysOnItsStore, UsesStoreWords;

    #[Locked]
    public ?int $typeId = null;

    public function mount(LodgingRoomTypeRepositoryContract $types, LodgingRoomRepositoryContract $rooms, ?int $id = null): void
    {
        $storeId = $this->storeId();
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->loadRooms([]);

            return;
        }

        $type = $types->findForSeller($id, $storeId) ?? abort(404);
        $this->typeId = (int) $type->id;
        $this->fillForm([
            'room_type' => $type->name,
            'price_per_night_rupees' => $type->pricePerNight()->toRupees(),
            'guests' => (string) $type->max_guests,
        ]);
        $this->loadRooms($rooms->ofType($this->typeId, $storeId));
        $this->loadPhotoPaths($type->photos ?? []);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->title())
            ->subtitle('One room type can have many rooms of the same kind and price.')
            ->fields([
                Field::text('room_type', 'Room type')->required()->width(4)->placeholder('Standard AC Room'),
                Field::money('price_per_night_rupees', 'Price per night')->required()->width(4)
                    ->hint('For one room for one night.'),
                Field::number('guests', 'Number of guests')->required()->width(4)->placeholder('2')
                    ->hint('The most guests who can stay in one room.'),
                Field::view('rooms', 'Rooms', 'seller-lodging::types.rooms-field')->required()->errorPrefixes('roomNames.'),
                Field::view('photos', 'Photos', 'seller-lodging::types.photos-field')->required()
                    ->errorPrefixes('photoOrder', 'incomingPhotos', 'newPhotos.'),
            ])
            ->submitLabel($this->typeId === null ? 'Add room type' : 'Save changes')
            ->cancelRoute('seller.lodging.types');
    }

    protected function rules(): array
    {
        return [
            ...RoomTypeRules::rules('form.'),
            ...$this->roomRules(),
            ...$this->photoRules(),
            'photoOrder' => ['required', 'array', 'max:'.SaveRoomTypeAction::MAX_PHOTOS],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            ...RoomTypeRules::messages('form.'),
            ...$this->roomMessages(),
            ...$this->photoMessages(),
            'photoOrder.required' => 'Add at least one photo.',
            'photoOrder.max' => 'A room type can have at most '.SaveRoomTypeAction::MAX_PHOTOS.' photos.',
        ];
    }

    protected function persist(): ?string
    {
        try {
            $type = app(SaveRoomTypeAction::class)->handle($this->storeId(), new RoomTypeData(
                name: trim((string) $this->form['room_type']),
                pricePerNightPaise: RoomTypeRules::pricePaise($this->form['price_per_night_rupees']),
                maxGuests: (int) $this->form['guests'],
                rooms: $this->typedRooms(),
                photos: $this->orderedPhotos(),
            ), $this->typeId);
        } catch (LodgingRefusedException $e) {
            return $this->refused($e);
        }

        session()->flash('success', "Room type \"{$type->name}\" saved.");

        return $this->backToList();
    }

    /** The message at the field it is about; a room type that is gone goes back to the list. */
    private function refused(LodgingRefusedException $e): ?string
    {
        if ($e->field === 'room_type') {
            session()->flash('error', $e->getMessage());

            return $this->backToList();
        }

        $this->addError(match (true) {
            $e->field === 'name' => 'form.room_type',
            $e->field === 'price' => 'form.price_per_night_rupees',
            str_starts_with($e->field, 'rooms.') => $this->roomRowAt((int) substr($e->field, 6)),
            default => 'form.'.$e->field,
        }, $e->getMessage());
        $this->focusFirstInvalid();

        return null;
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => $this->title(),
            'breadcrumbs' => [['label' => 'Lodging bookings', 'route' => 'seller.lodging.index'],
                ['label' => 'Room types', 'route' => 'seller.lodging.types'], ['label' => $this->title()]],
        ]);
    }

    protected function listRoute(): string
    {
        return 'seller.lodging.types';
    }

    /** For the photo tips in the store's own words. */
    private function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }

    private function title(): string
    {
        return $this->typeId === null ? 'Add room type' : 'Edit room type';
    }
}
