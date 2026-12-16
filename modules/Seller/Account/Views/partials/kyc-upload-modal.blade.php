{{-- The per-row Add / Edit modal, opened by KycDocuments::openUpload(). Drawn by
     Livewire (not Bootstrap JS) so it survives re-renders. Expects: $type,
     $editing (?SellerDocument, the paper being edited), $account, $kyc. --}}
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true"
    aria-labelledby="kyc-upload-title" style="background: rgba(0, 0, 0, .5);" data-kyc-upload-modal
    wire:keydown.escape="closeUpload">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" wire:submit="save" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="kyc-upload-title">{{ $editing === null ? 'Add' : 'Edit' }} {{ $type->label() }}</h5>
                <button type="button" class="btn-close" aria-label="Close" wire:click="closeUpload"></button>
            </div>

            <div class="modal-body">
                <p class="f-light">{{ $type->hint() }}</p>

                @if ($editing !== null)
                    <p class="mb-2">Current file: {{ $editing->original_name }}</p>
                    <div class="alert alert-light-warning" role="note">
                        Saving a new file replaces the current one, and the document goes back to “Awaiting check”.
                        @if ($kyc->tradingRestsOn($account, $editing))
                            <strong class="d-block" data-kyc-trading-warning>Your stores will be hidden from customers until the new file is verified.</strong>
                        @endif
                    </div>
                @endif

                @error('uploadType')
                    <div class="alert alert-light-danger" data-crud-field="uploadType" data-crud-error>{{ $message }}</div>
                @enderror

                <div data-crud-field="upload">
                    <label class="form-label" for="field-upload">
                        {{ $editing === null ? 'File' : 'New file' }}
                        <span class="text-danger" aria-hidden="true">*</span>
                        <span class="visually-hidden">required</span>
                    </label>
                    <input id="field-upload" type="file" wire:model="upload" accept=".pdf,.jpg,.jpeg,.png"
                        class="form-control @error('upload') is-invalid @enderror">

                    @error('upload')
                        <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
                    @else
                        <small class="form-text f-light">{{ \App\Pictures\DocumentStore::HINT }}</small>
                    @enderror

                    @include('crud.clear-failed-upload', ['model' => 'upload'])

                    <div wire:loading wire:target="upload">
                        <small class="form-text f-light">Reading the file…</small>
                    </div>

                    {{-- Preview before upload (rule 5); a PDF shows its name only. --}}
                    @if ($upload instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile && ! $errors->has('upload'))
                        <div class="mt-2" wire:loading.remove wire:target="upload">
                            @if ($upload->isPreviewable())
                                <img src="{{ $upload->temporaryUrl() }}" alt="Selected document preview" class="rounded border"
                                    style="max-width:220px;max-height:160px;object-fit:contain">
                            @else
                                <small class="form-text f-light">Selected: {{ $upload->getClientOriginalName() }}</small>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" wire:click="closeUpload">Cancel</button>
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save,upload">
                    <span wire:loading.remove wire:target="save">Save</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </form>
    </div>
</div>
