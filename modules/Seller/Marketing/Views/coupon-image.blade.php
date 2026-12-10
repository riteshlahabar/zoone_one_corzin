{{-- Field::view('image', …) on CouponForm (HandlesCouponImage). Binds to
     form.image, so the kit's inline error and focus-first-invalid apply.
     Preview = the picked file, else the saved image, unless marked for removal. --}}
@php
    $picked = $this->pickedImage();
    $previewUrl = $picked && method_exists($picked, 'isPreviewable') && $picked->isPreviewable() && ! $errors->has('form.image')
        ? $picked->temporaryUrl() : null;
    $removing = (bool) ($form['remove_image'] ?? false);
    $shown = $previewUrl ?? ($removing ? null : $currentImageUrl);
@endphp
<div class="w-100">
    @if ($shown)
        <div class="d-flex align-items-end gap-3 mb-2 flex-wrap">
            <img src="{{ $shown }}" alt="Offer image preview" class="rounded border" width="240" height="120"
                style="object-fit:cover">
            <div class="d-flex flex-column gap-1">
                <span class="badge badge-light-{{ $previewUrl ? 'primary' : 'secondary' }}">{{ $previewUrl ? 'New image — saved when you press save' : 'Current image' }}</span>
                <button type="button" class="btn btn-outline-danger btn-xs" wire:click="removeImage">Remove image</button>
            </div>
        </div>
    @elseif ($removing)
        <p class="f-12 text-danger mb-2">The image will be removed when you save — the store's cover is shown instead.
            <a href="#" wire:click.prevent="undoRemoveImage">Undo</a></p>
    @endif

    <input id="field-image" type="file" accept="image/jpeg,image/png,image/webp"
        class="form-control @error('form.image') is-invalid @enderror" wire:model="form.image">
    <div wire:loading wire:target="form.image" class="f-12 f-light mt-1">Uploading…</div>
    @if ($shown)
        <small class="form-text f-light d-block">Choose a new file to replace it.</small>
    @endif
</div>
