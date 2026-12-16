{{-- Reason box for rejecting one KYC paper (ReviewsKycDocuments::rejectDocument). --}}
<form wire:submit="rejectDocument" novalidate class="w-100 mt-2" data-crud-field="documentReason"
    x-data x-init="$el.querySelector('input').focus()">
    <label class="form-label" for="field-documentReason">
        Reason shown to the seller
        <span class="text-danger" aria-hidden="true">*</span>
        <span class="visually-hidden">required</span>
    </label>
    <input id="field-documentReason" type="text" wire:model="documentReason"
        class="form-control form-control-sm @error('documentReason') is-invalid @enderror"
        placeholder="e.g. The photo is blurred — the number cannot be read.">
    @error('documentReason')
        <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
    @enderror
    <div class="d-flex flex-wrap gap-2 mt-2">
        <button type="submit" class="btn btn-sm btn-danger">Reject document</button>
        <button type="button" class="btn btn-sm btn-light" wire:click="cancelRejectDocument">Cancel</button>
    </div>
</form>
