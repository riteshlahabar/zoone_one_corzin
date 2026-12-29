{{-- Item photos (HandlesItemPhotos) on the product and service forms, and on one
     variation in the Variations card, which shares the page with the product's
     own photos and so passes $idPrefix and $saveWith. Nothing is stored until the form
     is saved. Drag a tile, or use the arrows, to reorder; the first tile is
     the cover. Each tile has Replace and Remove (applied when the form is
     saved), and the Upload button adds photos up to the limit.
     Drag-and-drop is Alpine (bundled with Livewire) and posts only tokens,
     never paths. --}}
@php($tiles = $this->photoTiles())
@php($idPrefix ??= '')
{{-- The Variations card passes the store's $words; the forms have words(). --}}
@include('seller-catalog::photo-tips', ['words' => $words ?? $this->words()])
<div data-crud-field="incomingPhotos">
    @include('crud.image-upload-button', ['id' => $idPrefix.'field-photos', 'model' => 'incomingPhotos', 'hasImage' => false,
        'multiple' => true, 'label' => 'Upload', 'invalid' => $errors->has('incomingPhotos') || $errors->has('photoOrder'),
        'disabled' => count($tiles) >= \App\Actions\Catalog\SaveItemPhotosAction::MAX])
    @foreach (array_merge($errors->get('incomingPhotos'), $errors->get('photoOrder')) as $message)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @endforeach
    <small class="form-text f-light d-block">{{ count($tiles) }} of {{ \App\Actions\Catalog\SaveItemPhotosAction::MAX }} photos.
        Photos are saved when you save the {{ $saveWith ?? 'form' }}.</small>
</div>

@if ($tiles !== [])
    <div class="d-flex flex-wrap gap-3 mt-3" x-data="{ dragging: null }">
        @foreach ($tiles as $index => $tile)
            <div wire:key="photo-{{ $tile['token'] }}" data-crud-field="newPhotos.{{ $tile['token'] }}"
                class="border rounded p-2 text-center {{ $index === 0 ? 'border-primary' : '' }}" style="width: 150px"
                draggable="true"
                x-on:dragstart="dragging = '{{ $tile['token'] }}'"
                x-on:dragover.prevent
                x-on:drop.prevent="if (dragging && dragging !== '{{ $tile['token'] }}') {
                    const order = @js(array_column($tiles, 'token')).filter(t => t !== dragging);
                    order.splice(order.indexOf('{{ $tile['token'] }}'), 0, dragging);
                    $wire.reorderPhotos(order);
                } dragging = null">
                <div class="position-relative">
                    @if ($tile['url'])
                        <x-viewer.thumb :src="$tile['url']" :title="$tile['name']" :group="$idPrefix.'item-photos'" link-class="w-100" class="img-fluid rounded"
                            style="height: 110px; width: 100%; object-fit: cover" />
                    @else
                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 110px">
                            <i class="fa-solid fa-image f-light"></i></div>
                    @endif
                    @if ($index === 0)
                        <span class="badge badge-primary position-absolute top-0 start-0 m-1">Cover</span>
                    @endif
                </div>
                <div class="f-12 text-truncate mt-1" title="{{ $tile['name'] }}">{{ $tile['name'] }}</div>
                <div class="d-flex justify-content-center gap-1 mt-1">
                    <button type="button" class="btn btn-xs btn-light px-2" title="Move left" aria-label="Move left"
                        wire:click="movePhoto('{{ $tile['token'] }}', -1)" @disabled($index === 0)>
                        <i class="fa-solid fa-arrow-left"></i></button>
                    <button type="button" class="btn btn-xs btn-light px-2" title="Move right" aria-label="Move right"
                        wire:click="movePhoto('{{ $tile['token'] }}', 1)" @disabled($loop->last)>
                        <i class="fa-solid fa-arrow-right"></i></button>
                </div>
                <div class="mt-1">
                    @include('crud.image-upload-button', ['id' => $idPrefix.'replace-photo-'.$tile['token'],
                        'model' => 'replacementPhotos.'.$tile['token'], 'hasImage' => true,
                        'invalid' => $errors->has('newPhotos.'.$tile['token'])])
                </div>
                @if ($index !== 0)
                    <button type="button" class="btn btn-link btn-sm p-0 mt-1 f-12"
                        wire:click="makeCover('{{ $tile['token'] }}')">Make cover</button>
                @endif
                <button type="button" class="btn btn-link btn-sm p-0 mt-1 f-12 text-danger d-block mx-auto"
                    wire:click="removePhoto('{{ $tile['token'] }}')">Remove</button>
                @error('newPhotos.'.$tile['token'])
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        @endforeach
    </div>
@endif
