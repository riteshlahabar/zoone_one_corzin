{{-- One image upload with preview, current image, Replace and (when allowed)
     Remove — rule 5. Used as Field::view(key, label, 'crud.image-field').
     The component provides imageFieldState($key):
       model      — the wire:model path of the upload (e.g. 'form.image', 'logo')
       saved      — URL of the saved image, or null
       removeFlag — the bool property path that marks the saved image for
                    removal on save (e.g. 'removeImages.logo'), or null when the
                    image may only be replaced
       shape      — CSS width/height for the thumbnail
       accept     — file types offered when choosing; JPG, PNG and WebP by default
       fit        — 'contain' shows the whole picture; 'cover' (default) fills the box
     Errors and the hint come from the surrounding form field. --}}
@php
    $state = $this->imageFieldState($field->key);
    $model = $state['model'];
    $picked = data_get($this, $model);
    $removeFlag = $state['removeFlag'] ?? null;
    $removing = $removeFlag !== null && (bool) data_get($this, $removeFlag);
    $newUrl = $picked instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile && $picked->isPreviewable()
        && ! $errors->has($model) ? $picked->temporaryUrl() : null;
    $savedUrl = $removing ? null : $state['saved'];
    $shape = $state['shape'] ?? 'width:96px;height:96px';
    $fit = $state['fit'] ?? 'cover';
@endphp
<div class="w-100">
    <div class="d-flex align-items-center gap-3 mb-2 flex-wrap">
        @if ($newUrl)
            <x-viewer.thumb :src="$newUrl" :title="'New '.strtolower($field->label)" class="rounded border" style="{{ $shape }};object-fit:{{ $fit }}" />
            <span class="f-12">New image — saved when you save the form.</span>
        @elseif ($savedUrl)
            <x-viewer.thumb :src="$savedUrl" :title="'Current '.strtolower($field->label)" class="rounded border" style="{{ $shape }};object-fit:{{ $fit }}" />
            @if ($removeFlag !== null)
                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="$set('{{ $removeFlag }}', true)">Remove</button>
            @endif
        @elseif ($removing)
            <span class="f-12">Will be removed when you save.</span>
            <button type="button" class="btn btn-sm btn-link" wire:click="$set('{{ $removeFlag }}', false)">Undo</button>
        @endif
    </div>

    @include('crud.image-upload-button', ['id' => 'field-'.$field->key, 'model' => $model, 'accept' => $state['accept'] ?? null,
        'hasImage' => $savedUrl !== null || $picked instanceof \Illuminate\Http\UploadedFile, 'invalid' => $errors->has($model)])
</div>
