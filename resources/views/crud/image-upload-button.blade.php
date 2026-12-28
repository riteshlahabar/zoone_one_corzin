{{-- One image file input shown as a single button. Before an image exists it reads
     "Upload"; once one exists it reads "Replace": picking a file swaps it on
     save, and the save Action deletes the old file. Removal, where allowed,
     is a separate control (crud.image-field). The input stays focusable (visually
     hidden, not display:none) so focus-first-invalid still reaches it.
     Expects: $id, $model, $hasImage; optional $invalid, $disabled, $multiple, $accept, $label (instead of Upload). --}}
@php
    $hasImage = (bool) ($hasImage ?? false);
    $invalid = (bool) ($invalid ?? false);
    $disabled = (bool) ($disabled ?? false);
@endphp
<label for="{{ $id }}" data-image-upload="{{ $hasImage ? 'replace' : 'upload' }}"
    @class(['btn btn-sm mb-0', 'btn-outline-danger' => $invalid, 'btn-outline-primary' => ! $invalid, 'disabled' => $disabled])>
    <i class="fa-solid fa-{{ $hasImage ? 'arrows-rotate' : 'upload' }} me-1" aria-hidden="true"></i><span data-upload-label>{{ $hasImage ? 'Replace' : ($label ?? 'Upload') }}</span>
</label>
<input id="{{ $id }}" type="file" accept="{{ $accept ?? 'image/jpeg,image/png,image/webp' }}"
    @class(['visually-hidden', 'is-invalid' => $invalid]) wire:model="{{ $model }}"
    @if (! empty($multiple)) multiple @endif @disabled($disabled)>
<div wire:loading wire:target="{{ $model }}" class="f-12 f-light mt-1">Uploading…</div>
@include('crud.clear-failed-upload', ['model' => $model])
