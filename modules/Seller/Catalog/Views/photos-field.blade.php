{{-- Product photos (HandlesItemPhotos). Nothing is stored until the form
     is saved. Drag a tile, or use the arrows, to reorder; the first tile is
     the cover. Drag-and-drop is Alpine (bundled with Livewire) and posts
     only tokens, never paths. --}}
@php($tiles = $this->photoTiles())
<div data-crud-field="incomingPhotos">
    <input id="field-photos" type="file" multiple accept="image/jpeg,image/png,image/webp"
        class="form-control @error('incomingPhotos') is-invalid @enderror @error('photoOrder') is-invalid @enderror"
        wire:model="incomingPhotos" @disabled(count($tiles) >= \App\Actions\Catalog\SaveItemPhotosAction::MAX)>
    <div wire:loading wire:target="incomingPhotos" class="f-12 f-light mt-1">Uploading…</div>
    @foreach (array_merge($errors->get('incomingPhotos'), $errors->get('photoOrder')) as $message)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @endforeach
    <small class="form-text f-light d-block">{{ count($tiles) }} of {{ \App\Actions\Catalog\SaveItemPhotosAction::MAX }} photos.
        Photos are saved when you press {{ $this->isEditing() ? 'Save item' : 'Create item' }}.</small>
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
                        <img src="{{ $tile['url'] }}" alt="{{ $tile['name'] }}" class="img-fluid rounded"
                            style="height: 110px; width: 100%; object-fit: cover">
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
                    <button type="button" class="btn btn-xs btn-outline-danger px-2" title="Remove" aria-label="Remove photo"
                        wire:click="removePhoto('{{ $tile['token'] }}')"><i class="fa-solid fa-trash-can"></i></button>
                </div>
                @if ($index !== 0)
                    <button type="button" class="btn btn-link btn-sm p-0 mt-1 f-12"
                        wire:click="makeCover('{{ $tile['token'] }}')">Make cover</button>
                @endif
                @error('newPhotos.'.$tile['token'])
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        @endforeach
    </div>
@endif
