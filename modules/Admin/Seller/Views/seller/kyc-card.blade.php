{{-- One KYC document card. Expects: $seller, $type (SellerDocumentType), $document (?SellerDocument),
     $required (bool, per KycRequirement for this store). --}}
@php
    $url = $document ? (isset($kycAccountId) ? route('admin.vendor.document', ['account' => $kycAccountId, 'document' => $document->id]) : route('admin.seller.document', ['seller' => $seller->id, 'document' => $document->id])) : null;
@endphp
<div class="card h-100 mb-0 border shadow-none" data-kyc-card="{{ $type->value }}">
    <div class="d-flex align-items-center justify-content-center bg-light rounded-top overflow-hidden"
        style="height: 150px;">
        @if ($document === null)
            <i class="fa-regular fa-file f-36 f-light" aria-hidden="true"></i>
        @elseif ($document->isImage())
            <img src="{{ $url }}" alt="{{ $type->label() }} preview" loading="lazy"
                class="w-100 h-100" style="object-fit: cover; cursor: zoom-in;"
                wire:click="openDocument({{ $document->id }})">
        @else
            <button type="button" class="btn btn-link text-danger" wire:click="openDocument({{ $document->id }})"
                aria-label="Open {{ $type->label() }}">
                <i class="fa-solid fa-file-pdf" style="font-size: 3rem;" aria-hidden="true"></i>
                <span class="d-block f-12 mt-1">PDF</span>
            </button>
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
        @include('admin::seller.kyc-status', ['document' => $document])
    </div>

    @if ($document)
        <div class="card-footer p-3 d-flex flex-wrap gap-2 align-items-center">
            <button type="button" class="btn btn-sm btn-outline-info" wire:click="openDocument({{ $document->id }})"
                data-kyc-open>
                Open
            </button>
            @unless ($document->isVerified())
                <button type="button" class="btn btn-sm btn-primary" wire:click="verifyDocument({{ $document->id }})"
                    data-kyc-verify>
                    Verify
                </button>
            @endunless
            @if ($document->isVerified())
                <button type="button" class="btn btn-sm btn-link text-muted p-0 ms-auto"
                    wire:click="toggleDocument({{ $document->id }})">
                    Unverify
                </button>
            @elseif (! $document->isRejected())
                <button type="button" class="btn btn-xs btn-link text-danger p-0 ms-auto"
                    wire:click="askRejectDocument({{ $document->id }})" data-kyc-reject>
                    Reject
                </button>
            @endif

            @if ($rejectingDocumentId === $document->id && $viewingDocumentId === null)
                @include('admin::seller.kyc-reject-form')
            @endif
        </div>
    @endif
</div>
