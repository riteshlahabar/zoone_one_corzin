{{-- Category / super-category → Image. Binds to the component's own $image
     (HandlesCategoryImage), so its error key is `image`. JPG/PNG/WebP, 10 MB.
     No SVG: it can carry script. A saved image can be replaced, or removed
     with the Remove button (applied when the form is saved). --}}
@php
    $savedUrl = $this->removeImage ? null : $this->currentImageUrl();
    $newUrl = $this->newImagePreviewUrl();
@endphp
<div class="w-100">
    <div class="d-flex align-items-center gap-3 mb-2">
        @if ($newUrl)
            <x-viewer.thumb :src="$newUrl" title="New image" alt="New image preview" class="rounded border"
                style="width:80px;height:80px;object-fit:cover" />
            <span class="f-12">New image — saved when you save the form.</span>
        @elseif ($savedUrl)
            <x-viewer.thumb :src="$savedUrl" title="Current image" class="rounded border"
                style="width:80px;height:80px;object-fit:cover" />
            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="$set('removeImage', true)">Remove image</button>
        @elseif ($removeImage)
            <span class="f-12">Image will be removed when you save.</span>
            <button type="button" class="btn btn-sm btn-link" wire:click="$set('removeImage', false)">Undo</button>
        @endif
    </div>

    @include('crud.image-upload-button', ['id' => 'field-image', 'model' => 'image',
        'hasImage' => $savedUrl !== null || $image !== null, 'invalid' => $errors->has('image')])

    @error('image')
        <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
    @else
        <small class="form-text f-light d-block">JPG, PNG or WebP. {{ \App\Pictures\PictureStore::HINT }} Recommended: square, 800 × 800 px.</small>
    @enderror
</div>
