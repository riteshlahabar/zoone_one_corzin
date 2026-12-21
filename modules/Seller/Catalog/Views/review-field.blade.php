{{-- Where the row stands inside the service form (a product has approval-notice).
     Services are not reviewed: they go live as soon as they are saved. A row rejected under the old admin review (removed 12-12-2026)
     goes live again when the seller saves it; its old note is kept for reference. --}}
<div class="d-flex flex-wrap align-items-center gap-3">
    <span class="badge badge-light-{{ $statusColour }} f-14">{{ $statusLabel }}</span>

    <span class="f-light f-12">
        @if (! $this->isEditing())
            Your service goes live on the storefront as soon as you create it.
        @elseif ($statusLabel === \App\Enums\ItemStatus::Rejected->label())
            Rejected earlier by ZooneOne. Fix it and save to publish it again.
        @else
            Live on the storefront. Changes show as soon as you save.
        @endif
    </span>
</div>

@if ($statusReason)
    <div class="alert alert-light-danger mt-3 mb-0">
        <p class="mb-1 f-w-600">Earlier note from ZooneOne</p>
        <p class="mb-0">{{ $statusReason }}</p>
    </div>
@endif
