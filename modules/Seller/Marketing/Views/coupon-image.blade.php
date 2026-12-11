{{-- Field::view('image', …) on CouponForm (HandlesCouponImage). Binds to
     form.image, so the kit's inline error and focus-first-invalid apply.
     Preview = the picked file, else the saved image. A saved image is locked:
     no remove control, the button reads "Replace". --}}
@php
    $picked = $this->pickedImage();
    $previewUrl = $picked && method_exists($picked, 'isPreviewable') && $picked->isPreviewable() && ! $errors->has('form.image')
        ? $picked->temporaryUrl() : null;
    $shown = $previewUrl ?? $currentImageUrl;
@endphp
<div class="w-100">
    @if ($shown)
        <div class="d-flex align-items-end gap-3 mb-2 flex-wrap">
            <img src="{{ $shown }}" alt="Offer image preview" class="rounded border" width="240" height="120"
                style="object-fit:cover">
            <span class="badge badge-light-{{ $previewUrl ? 'primary' : 'secondary' }}">{{ $previewUrl ? 'New image — saved when you press save' : 'Current image' }}</span>
        </div>
    @endif

    @include('crud.image-upload-button', ['id' => 'field-image', 'model' => 'form.image',
        'hasImage' => $shown !== null, 'invalid' => $errors->has('form.image')])
</div>
