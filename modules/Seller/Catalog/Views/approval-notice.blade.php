{{-- Top of the item form (ShowsWaitingChange): where the product stands with
     ZooneOne, and what a save does. An approved product stays live while its
     change waits. --}}
@php
    $state = $this->approvalState();
    $product = $this->words()->product;
@endphp
@if ($state === null)
    <div class="alert alert-light-primary mb-0">
        ZooneOne checks every new {{ $product }} with its details and photos. Customers see it once it is approved.
    </div>
@else
    @php
        $item = $state['item'];
        $request = $item->isApprovedProduct() ? $item->changeRequest : null;
    @endphp
    <span class="badge badge-light-{{ $item->status->colour() }} f-14 mb-2" data-item-status>{{ $item->sellerStatusLabel() }}</span>

    @if ($item->is_stock_blocked)
        <div class="alert alert-light-danger mb-2">
            <p class="mb-0 f-w-600">Deactivated by ZooneOne. Customers cannot see it.</p>
            @if (filled($item->status_reason))<p class="mb-0 text-break">{{ $item->status_reason }}</p>@endif
        </div>
    @endif

    @if (filled($item->rejection_reason))
        <div class="alert alert-light-danger mb-2" data-rejection-reason>
            <p class="mb-1 f-w-600">{{ $request === null ? "ZooneOne rejected this {$product}" : 'ZooneOne rejected your last change' }}</p>
            <p class="mb-1 text-break" style="white-space: pre-line">{{ $item->rejection_reason }}</p>
            <p class="mb-0 f-12">
                {{ $request === null
                    ? 'Correct it below and save to send it for approval again.'
                    : 'Customers still see the approved version. The form below has your changes: correct them and save to send them again.' }}
            </p>
        </div>
    @endif

    @if ($request !== null)
        @if ($request->isPending())
            <div class="alert alert-light-warning mb-2" data-change-waiting>
                <p class="mb-1 f-w-600">Your changes are waiting for approval</p>
                <p class="mb-0">The form below shows your proposed changes, not what customers see now. Saving again replaces them.</p>
            </div>
        @endif
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="f-light f-12">Changed: {{ implode(', ', $state['changed']) }}.</span>
            <button type="button" class="btn btn-outline-danger btn-xs" wire:click="cancelChange" wire:loading.attr="disabled">
                {{ $request->isPending() ? 'Withdraw these changes' : 'Discard these changes' }}
            </button>
        </div>
    @endif

    <p class="f-light mb-0">
        @if ($item->isApprovedProduct())
            Changes to the name, photos or details go to ZooneOne for approval. Customers see the current version until then. Price and {{ $this->words()->countsStock ? 'stock' : 'availability' }} change at once.
        @elseif ($item->isNewForApproval())
            ZooneOne is checking this {{ $product }}. You can still change it. Customers see it once it is approved.
        @elseif (! filled($item->rejection_reason))
            Saving sends this {{ $product }} to ZooneOne for approval. Customers see it once it is approved.
        @endif
    </p>
@endif
