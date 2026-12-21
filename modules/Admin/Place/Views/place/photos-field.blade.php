{{-- The "More photos" field of the place form (HandlesPlacePhotos). Nothing is
     stored or deleted until the form is saved. --}}
@php($tiles = $this->photoTiles())
<div class="w-100">
    @include('crud.image-upload-button', ['id' => 'field-'.$field->key, 'model' => 'incomingPhotos', 'hasImage' => false,
        'multiple' => true, 'invalid' => $errors->has('incomingPhotos') || $errors->has('newPhotos'),
        'disabled' => count($tiles) >= \App\Actions\Place\SavePlaceAction::MAX_PHOTOS])
    @foreach (array_merge($errors->get('incomingPhotos'), $errors->get('newPhotos'), \Illuminate\Support\Arr::flatten($errors->get('newPhotos.*'))) as $message)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @endforeach
    <small class="form-text f-light d-block">{{ count($tiles) }} of {{ \App\Actions\Place\SavePlaceAction::MAX_PHOTOS }} more photos.
        They are saved when you save the form.</small>

    @if ($tiles !== [])
        <div class="d-flex flex-wrap gap-3 mt-3">
            @foreach ($tiles as $tile)
                <div class="border rounded p-2 text-center" style="width:150px" wire:key="photo-{{ $tile['key'] }}">
                    @if ($tile['url'])
                        <x-viewer.thumb :src="$tile['url']" :title="$tile['name']" group="place-photos" link-class="w-100"
                            class="img-fluid rounded" style="height:100px;width:100%;object-fit:cover" />
                    @else
                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height:100px">
                            <i class="fa-solid fa-image f-light"></i></div>
                    @endif
                    <div class="f-12 text-truncate mt-1" title="{{ $tile['name'] }}">{{ $tile['name'] }}</div>
                    <button type="button" class="btn btn-link btn-sm p-0 f-12 text-danger" wire:click="{{ $tile['remove'] }}">Remove</button>
                </div>
            @endforeach
        </div>
    @endif
</div>
