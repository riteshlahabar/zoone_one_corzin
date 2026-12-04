{{-- One confirm modal per table, driven by data-crud-* attributes on row buttons.
     Bootstrap markup rather than window.confirm(), which would block Livewire. --}}
<div class="modal fade" id="crudConfirmModal" tabindex="-1" aria-hidden="true" wire:ignore>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" data-crud-confirm-title>Are you sure?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" data-crud-confirm-message></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" data-crud-confirm-accept>Confirm</button>
            </div>
        </div>
    </div>
</div>
