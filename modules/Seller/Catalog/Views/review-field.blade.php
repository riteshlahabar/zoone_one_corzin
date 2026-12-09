{{-- Where the row stands inside the item form. Items go live as soon as they
     are saved, so there is no move for the seller to make here — only a
     ZooneOne takedown, with its reason, is worth explaining. --}}
<div class="d-flex flex-wrap align-items-center gap-3">
    <span class="badge badge-light-{{ $statusColour }} f-14">{{ $statusLabel }}</span>

    <span class="f-light f-12">
        @if (! $this->isEditing())
            Your item goes live on the storefront as soon as you create it.
        @elseif ($statusReason || $statusLabel === \App\Enums\ItemStatus::Rejected->label())
            ZooneOne has taken this item down. Fix it and contact ZooneOne to put it back.
        @else
            Live on the storefront. Changes show as soon as you save.
        @endif
    </span>
</div>

@if ($statusReason)
    <div class="alert alert-light-danger mt-3 mb-0">
        <p class="mb-1 f-w-600">Why ZooneOne took it down</p>
        <p class="mb-0">{{ $statusReason }}</p>
    </div>
@endif
