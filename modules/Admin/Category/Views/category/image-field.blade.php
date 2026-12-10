{{-- Category / super-category → Image. Binds to the component's own $image
     (HandlesCategoryImage), so its error key is `image`. JPG/PNG/WebP, 1 MB.
     No SVG: it can carry script. --}}
@php
    $savedUrl = $this->currentImageUrl();
    $newUrl = $this->newImagePreviewUrl();
@endphp
<div class="w-100">
    <div class="d-flex align-items-center gap-3 mb-2">
        @if ($newUrl)
            <img src="{{ $newUrl }}" alt="New image preview" class="rounded border"
                style="width:80px;height:80px;object-fit:cover">
            <div>
                <span class="f-12 d-block">New image — saved when you save the form.</span>
                <button type="button" class="btn btn-outline-secondary btn-xs" wire:click="clearNewImage">Cancel new image</button>
            </div>
        @elseif ($savedUrl && ! $removeImage)
            <img src="{{ $savedUrl }}" alt="Current image" class="rounded border"
                style="width:80px;height:80px;object-fit:cover">
            <button type="button" class="btn btn-outline-danger btn-xs" wire:click="$set('removeImage', true)">Remove image</button>
        @elseif ($savedUrl && $removeImage)
            <p class="f-12 text-danger mb-0">The image will be removed when you save.
                <a href="#" wire:click.prevent="$set('removeImage', false)">Undo</a></p>
        @endif
    </div>

    <input id="field-image" type="file" accept="image/jpeg,image/png,image/webp"
        class="form-control @error('image') is-invalid @enderror" wire:model="image">
    <div wire:loading wire:target="image" class="f-12 f-light">Uploading…</div>

    @error('image')
        <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
    @else
        <small class="form-text f-light">JPG, PNG or WebP, up to 1 MB. Recommended: square, 800 × 800 px.
            {{ $savedUrl ? 'Pick a new file to replace the current image.' : '' }}</small>
    @enderror
</div>
