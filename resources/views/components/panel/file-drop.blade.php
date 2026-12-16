{{-- One file field of a Livewire screen (WithGuardedUploads): choose or drop a
     file, see its progress, name and preview, with the error under it. The real
     file input covers the zone, so clicking, dropping and the keyboard are the
     browser's own. Styles live in public/assets/css/zooneone-documents.css.

     model: the upload property. file: its current value. The id, and the focus on
     a refused field, are the caller's. --}}
@props(['id', 'model', 'file' => null, 'hint' => \App\Pictures\DocumentStore::HINT, 'accept' => '.pdf,.jpg,.jpeg,.png'])
@php
    $failed = $errors->has($model);
    $chosen = $file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile && ! $failed ? $file : null;
@endphp
<div x-data="{ over: false, sending: false, percent: 0 }"
    x-on:livewire-upload-start="sending = true; percent = 0"
    x-on:livewire-upload-progress="percent = $event.detail.progress"
    x-on:livewire-upload-finish="sending = false"
    x-on:livewire-upload-cancel="sending = false"
    x-on:livewire-upload-error="sending = false" {{ $attributes }}>
    <div @class(['filedrop', 'is-invalid' => $failed, 'is-chosen' => $chosen]) x-bind:class="over && 'is-over'">
        <input id="{{ $id }}" type="file" wire:model="{{ $model }}" accept="{{ $accept }}" class="filedrop-input"
            aria-describedby="{{ $id }}-note" @if ($failed) aria-invalid="true" @endif
            x-on:dragenter="over = true" x-on:dragleave="over = false" x-on:drop="over = false">
        <span class="docicon tone-primary"><i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i></span>
        <span class="filedrop-text">
            <strong>{{ $chosen ? 'Choose a different file' : 'Choose a file' }}</strong> or drop it here
            <small class="f-light">{{ $hint }}</small>
        </span>
    </div>

    <div class="filedrop-progress" x-show="sending" style="display:none" role="status">
        <span>Uploading… <span x-text="percent + '%'"></span></span>
        <div class="progress"><div class="progress-bar" x-bind:style="'width:' + percent + '%'"></div></div>
    </div>

    <div id="{{ $id }}-note">
        @error($model)
            <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
        @enderror
    </div>

    @include('crud.clear-failed-upload', ['model' => $model])

    @if ($chosen)
        <div class="filechosen" x-show="! sending">
            @if ($chosen->isPreviewable())
                <x-viewer.thumb :src="$chosen->temporaryUrl()" :title="$chosen->getClientOriginalName()" alt="Selected document preview" />
            @else
                <span class="docicon tone-danger"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i></span>
            @endif
            <span class="docbody">
                <span class="docname">Selected: {{ $chosen->getClientOriginalName() }}</span>
                <span class="dochint">{{ \App\Support\FileSize::label((int) max(1, round($chosen->getSize() / 1024))) }}</span>
            </span>
        </div>
    @endif
</div>
