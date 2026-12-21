{{-- One KYC document card. Expects: $seller, $type (SellerDocumentType), $document (?SellerDocument),
     $required (bool, per KycRequirement for this store). A retired type can only be viewed. --}}
@php
    // The popup's attributes; the bag prints them as they are, so each value is escaped here.
    $viewer = new \Illuminate\View\ComponentAttributeBag($document === null ? [] : array_map('e', [
        'data-viewer' => $type->label(),
        'data-viewer-group' => 'kyc',
        'data-viewer-type' => $document->isImage() ? 'image' : 'pdf',
        'data-viewer-note' => $document->original_name.' · '.$document->sizeForHumans(),
    ]));
    $url = $document ? (isset($kycAccountId) ? route('admin.vendor.document', ['account' => $kycAccountId, 'document' => $document->id]) : route('admin.seller.document', ['seller' => $seller->id, 'document' => $document->id])) : null;
@endphp
<div class="card h-100 mb-0 border shadow-none" data-kyc-card="{{ $type->value }}" data-viewer-scope>
    <div class="d-flex align-items-center justify-content-center bg-light rounded-top overflow-hidden"
        style="height: 150px;">
        @if ($document === null)
            <i class="fa-regular fa-file f-36 f-light" aria-hidden="true"></i>
        @elseif ($document->isImage())
            <a href="{{ $url }}" class="zv-thumb w-100 h-100" aria-label="View {{ $type->label() }}" {{ $viewer }}>
                <img src="{{ $url }}" alt="{{ $type->label() }} preview" loading="lazy"
                    class="w-100 h-100" style="object-fit: cover;"></a>
        @else
            <a href="{{ $url }}" class="btn btn-link text-danger text-decoration-none flex-column" aria-label="View {{ $type->label() }}" {{ $viewer }}>
                <i class="fa-solid fa-file-pdf" style="font-size: 3rem;" aria-hidden="true"></i>
                <span class="d-block f-12 mt-1">PDF</span>
            </a>
        @endif
    </div>

    <div class="card-body p-3">
        <h6 class="mb-1">
            {{ $type->label() }}
            @if ($required)
                <span class="text-danger" title="Required">*</span>
            @endif
        </h6>
        <p class="f-12 f-light mb-2">
            @if ($document)
                Uploaded {{ \App\Support\IstDate::dateTime($document->created_at) }} IST
                · {{ $document->sizeForHumans() }}
            @elseif ($type->isRequired() && ! $required)
                Waived: this store was approved before back sides were required.
            @else
                The seller has not uploaded this yet.
            @endif
        </p>
        @if ($type->isRetired())
            <span class="badge badge-light-secondary" data-kyc-status="retired">No longer needed</span>
        @else
            @include('admin::seller.kyc-status', ['document' => $document])
        @endif
    </div>

    @if ($document)
        <div class="card-footer p-3 d-flex flex-wrap gap-2 align-items-center">
            <a href="{{ $url }}" class="btn btn-sm btn-outline-info" aria-label="View {{ $type->label() }}"
                {{ $viewer }} data-kyc-open>View</a>
            @unless ($type->isRetired() || $document->isVerified())
                <button type="button" class="btn btn-sm btn-primary" wire:click="verifyDocument({{ $document->id }})"
                    data-kyc-verify data-viewer-action="verify">
                    Verify
                </button>
            @endunless
            @if ($type->isRetired())
                {{-- Kept for reference: nothing to decide. --}}
            @elseif ($document->isVerified())
                <button type="button" class="btn btn-sm btn-link text-muted p-0 ms-auto"
                    wire:click="toggleDocument({{ $document->id }})">
                    Unverify
                </button>
            @elseif (! $document->isRejected())
                <button type="button" class="btn btn-sm btn-outline-danger"
                    wire:click="askRejectDocument({{ $document->id }})" data-kyc-reject data-viewer-action="reject">
                    Reject
                </button>
            @endif

            @if ($rejectingDocumentId === $document->id)
                @include('admin::seller.kyc-reject-form')
            @endif
        </div>
    @endif
</div>
