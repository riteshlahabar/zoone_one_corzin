{{-- The moderation panel inside the item form: where the row stands, why it was
     refused if it was, and the seller's one move on it.

     It is a Field::view() rather than a second card so it sits in the form's own
     flow and the kit keeps owning the page layout. --}}
<div class="d-flex flex-wrap align-items-center gap-3">
    <span class="badge badge-light-{{ $statusColour }} f-14">{{ $statusLabel }}</span>

    @if ($canSendForReview)
        <button type="button" class="btn btn-outline-primary btn-sm" wire:click="sendForReview"
            wire:loading.attr="disabled">
            Send for review
        </button>
        <span class="f-light f-12">
            ZooneOne checks it and either publishes it or tells you what to fix.
        </span>
    @elseif (! $this->isEditing())
        <span class="f-light f-12">
            Create the item first. You can send it for review once it is saved.
        </span>
    @else
        <span class="f-light f-12">
            There is nothing to send — this item is already with ZooneOne or published.
        </span>
    @endif
</div>

@if ($statusReason)
    <div class="alert alert-light-danger mt-3 mb-0">
        <p class="mb-1 f-w-600">ZooneOne refused this item</p>
        <p class="mb-0">{{ $statusReason }}</p>
    </div>
@endif
