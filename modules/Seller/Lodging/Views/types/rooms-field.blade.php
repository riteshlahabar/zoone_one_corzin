{{-- The rooms of a room type: one box for each room's name or number (NamesRooms),
     with the room's own photos (PhotographsRooms). --}}
@php($maxPhotos = \App\Actions\Lodging\SaveRoomTypeAction::MAX_PHOTOS)
<div x-data x-on:lodging-room-added.window="setTimeout(() => document.getElementById($event.detail.field)?.focus(), 60)">
    <p class="f-light f-12 mb-2">Type the name or number of each room, such as 101, 102 or Garden room.
        Add 1 to {{ $maxPhotos }} photos of each room, JPG, PNG or WebP, 10 MB each. The first one is the cover. Photos are saved when you save the room type.</p>
    <div class="row g-3">
        @foreach ($this->roomNames as $key => $name)
            @php($tiles = $this->roomPhotoTiles($key))
            <div class="col-12 col-xl-6" wire:key="room-{{ $key }}">
                <div class="border rounded p-2 h-100">
                    <div class="d-flex flex-wrap align-items-start gap-2">
                        <div class="flex-grow-1" style="min-width: 170px" data-crud-field="roomNames.{{ $key }}">
                            <div class="input-group">
                                <input type="text" id="{{ $loop->first ? 'field-rooms' : 'room-'.$key }}" class="form-control @error('roomNames.'.$key) is-invalid @enderror"
                                    wire:model="roomNames.{{ $key }}" wire:keydown.enter.prevent="addRoom" maxlength="{{ \Modules\Seller\Lodging\Livewire\RoomTypeRules::ROOM_LENGTH }}"
                                    placeholder="{{ 100 + $loop->iteration }}" autocomplete="off" aria-label="Room {{ $loop->iteration }}, name or number">
                                <button type="button" class="btn btn-outline-danger px-2" wire:click="removeRoom({{ \Illuminate\Support\Js::from($key) }})"
                                    title="Remove this room" aria-label="Remove room {{ $loop->iteration }}" @disabled(count($this->roomNames) === 1)>
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                            </div>
                            @error('roomNames.'.$key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div data-crud-field="roomPhotos.{{ $key }}">
                            @include('crud.image-upload-button', ['id' => 'photos-'.$key, 'model' => 'roomPhotos.'.$key, 'hasImage' => false, 'multiple' => true,
                                'label' => 'Add photos', 'invalid' => $errors->has('roomPhotos.'.$key), 'disabled' => count($tiles) >= $maxPhotos])
                            <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">required</span>
                        </div>
                    </div>
                    @include('seller-lodging::types.room-photos')
                </div>
            </div>
        @endforeach
    </div>
    <button type="button" class="btn btn-outline-primary btn-sm mt-2" wire:click="addRoom"
        @disabled(count($this->roomNames) >= \App\Actions\Lodging\SaveRoomTypeAction::MAX_ROOMS)>
        <i class="fa-solid fa-plus" aria-hidden="true"></i> Add room</button>
</div>
