{{-- The photos of one room row (PhotographsRooms): thumbnails with Replace, Move,
     Make cover and Remove; the first is the cover. The Add photos button is beside
     the room's name (rooms-field). Expects: $key (the row's own), $tiles, $name --}}
@php($max = \App\Actions\Lodging\SaveRoomTypeAction::MAX_PHOTOS)
@if ($tiles !== [])
    <div class="d-flex flex-wrap gap-2 mt-2">
        @foreach ($tiles as $tile)
            @php($call = \Illuminate\Support\Js::from($key).', '.\Illuminate\Support\Js::from($tile['token']))
            <div wire:key="room-photo-{{ $tile['token'] }}" data-crud-field="newPhotos.{{ $tile['token'] }}"
                class="border rounded p-1 text-center {{ $loop->first ? 'border-primary' : '' }}" style="width: 140px">
                <div class="position-relative">
                    @if ($tile['url'])
                        <x-viewer.thumb :src="$tile['url']" :title="$tile['name']" :group="'room-'.$key" link-class="w-100" class="rounded"
                            style="height: 92px; width: 100%; object-fit: cover" />
                    @else
                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 92px">
                            <i class="fa-solid fa-image f-light" aria-hidden="true"></i></div>
                    @endif
                    @if ($loop->first)
                        <span class="badge badge-primary position-absolute top-0 start-0 m-1">Cover</span>
                    @endif
                </div>
                <div class="f-12 text-truncate" title="{{ $tile['name'] }}">{{ $tile['name'] }}</div>
                <div class="d-flex justify-content-center gap-1 my-1">
                    <button type="button" class="btn btn-xs btn-light px-2" title="Move left" aria-label="Move left"
                        wire:click="moveRoomPhoto({{ $call }}, -1)" @disabled($loop->first)><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-xs btn-light px-2" title="Move right" aria-label="Move right"
                        wire:click="moveRoomPhoto({{ $call }}, 1)" @disabled($loop->last)><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                </div>
                @include('crud.image-upload-button', ['id' => 'replace-photo-'.$tile['token'], 'model' => 'replacementPhotos.'.$tile['token'],
                    'hasImage' => true, 'invalid' => $errors->has('newPhotos.'.$tile['token'])])
                @unless ($loop->first)
                    <button type="button" class="btn btn-link btn-sm p-0 mt-1 f-12 d-block mx-auto" wire:click="makeRoomCover({{ $call }})">Make cover</button>
                @endunless
                <button type="button" class="btn btn-link btn-sm p-0 mt-1 f-12 text-danger d-block mx-auto" wire:click="removeRoomPhoto({{ $call }})">Remove</button>
                @error('newPhotos.'.$tile['token'])<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </div>
@endif
@foreach ($errors->get('roomPhotos.'.$key) as $message)
    <div class="invalid-feedback d-block">{{ $message }}</div>
@endforeach
<small class="form-text f-light d-block">{{ $tiles === [] ? 'No photos of its own: customers see the room type photos.' : count($tiles).' of '.$max.' photos.' }}</small>
