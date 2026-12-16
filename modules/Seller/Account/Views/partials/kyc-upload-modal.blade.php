{{-- The per-row Add / Edit modal, opened by KycDocuments::openUpload(). Drawn by
     Livewire (not Bootstrap JS) so it survives re-renders. Expects: $type,
     $editing (?SellerDocument, the paper being edited), $account, $kyc. --}}
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true"
    aria-labelledby="kyc-upload-title" style="background: rgba(0, 0, 0, .5);" data-kyc-upload-modal
    wire:keydown.escape="closeUpload" x-data x-init="$el.focus()">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" wire:submit="save" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="kyc-upload-title">{{ $editing === null ? 'Add' : 'Edit' }} {{ $type->label() }}</h5>
                <button type="button" class="btn-close" aria-label="Close" wire:click="closeUpload"></button>
            </div>

            <div class="modal-body">
                <p class="f-light">{{ $type->hint() }}</p>

                @if ($editing !== null)
                    <div class="filechosen mt-0 mb-3">
                        <a class="docicon tone-{{ $editing->isImage() ? $type->colour() : 'danger' }}" href="{{ route('seller.kyc.document', ['document' => $editing->id]) }}"
                            aria-label="View {{ $type->label() }}" data-viewer="{{ $type->label() }}" data-viewer-type="{{ $editing->isImage() ? 'image' : 'pdf' }}" data-viewer-note="{{ $editing->original_name }}">
                            <i class="fa-solid {{ $editing->isImage() ? $type->icon() : 'fa-file-pdf' }}" aria-hidden="true"></i>
                            @if ($editing->isImage())
                                <img src="{{ route('seller.kyc.document', ['document' => $editing->id]) }}" alt="" onerror="this.remove()">
                            @endif
                        </a>
                        <span class="docbody">
                            <span class="docname">Current file: {{ $editing->original_name }}</span>
                            <span class="dochint">{{ $editing->sizeForHumans() }} · {{ $editing->statusLabel() }}</span>
                        </span>
                    </div>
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
                    <x-panel.file-drop id="field-upload" model="upload" :file="$upload" />
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-action btn-light" wire:click="closeUpload">Cancel</button>
                <button type="submit" class="btn btn-action btn-primary" wire:loading.attr="disabled" wire:target="save,upload">
                    <i class="fa-solid fa-check" aria-hidden="true" wire:loading.remove wire:target="save"></i>
                    <span class="spinner-border" aria-hidden="true" wire:loading wire:target="save"></span>
                    <span wire:loading.remove wire:target="save">Save</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </form>
    </div>
</div>
