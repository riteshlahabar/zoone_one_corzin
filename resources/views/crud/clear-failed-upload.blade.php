{{-- "Remove this file" beside an upload that failed or was refused, so the form
     can be saved without it (WithGuardedUploads). Expects: $model; optional $class. --}}
@if (method_exists($this, 'clearFailedUpload')
    && (isset($this->failedUploads[$model]) || ($errors->has($model) && data_get($this, $model) instanceof \Illuminate\Http\UploadedFile)))
    <button type="button" class="{{ $class ?? 'btn btn-link btn-sm p-0 mt-1 f-12 text-danger d-block' }}" data-clear-upload
        wire:click="clearFailedUpload('{{ $model }}')">Remove this file</button>
@endif
