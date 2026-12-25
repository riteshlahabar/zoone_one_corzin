{{-- The rooms of a room type (NamesRooms): one box for each room's name or number. --}}
<div x-data x-on:lodging-room-added.window="setTimeout(() => document.getElementById($event.detail.field)?.focus(), 60)">
    <p class="f-light f-12 mb-2">Type the name or number of each room, such as 101, 102 or Garden room.</p>
    <div class="row g-2">
        @foreach ($this->roomNames as $key => $name)
            <div class="col-6 col-md-4 col-xl-3" wire:key="room-{{ $key }}" data-crud-field="roomNames.{{ $key }}">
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
        @endforeach
    </div>
    <button type="button" class="btn btn-outline-primary btn-sm mt-2" wire:click="addRoom"
        @disabled(count($this->roomNames) >= \App\Actions\Lodging\SaveRoomTypeAction::MAX_ROOMS)>
        <i class="fa-solid fa-plus" aria-hidden="true"></i> Add room</button>
</div>
