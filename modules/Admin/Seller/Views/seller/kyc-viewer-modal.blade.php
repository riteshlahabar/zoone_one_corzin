{{-- The in-page KYC viewer, opened by ReviewsKycDocuments::openDocument(). A Bootstrap
     modal drawn by Livewire (not Bootstrap JS), so it survives re-renders and its
     Verify / Reject buttons stay live. The file is streamed inline by the admin-only
     document route. Expects: $seller, $document (SellerDocument). --}}
@php
    $url = (isset($kycAccountId) ? route('admin.vendor.document', ['account' => $kycAccountId, 'document' => $document->id]) : route('admin.seller.document', ['seller' => $seller->id, 'document' => $document->id]));
@endphp
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true"
    aria-labelledby="kyc-viewer-title" style="background: rgba(0, 0, 0, .6);" data-kyc-viewer
    wire:key="kyc-viewer-{{ $document->id }}" wire:keydown.escape.window="closeDocument">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-1" id="kyc-viewer-title">{{ $document->type->label() }}</h5>
                    <p class="f-12 f-light mb-0">
                        {{ $document->original_name }} · {{ $document->sizeForHumans() }} ·
                        uploaded {{ \App\Support\IstDate::dateTime($document->created_at) }} IST
                    </p>
                </div>
                <div class="ms-auto me-3">
                    @include('admin::seller.kyc-status', ['document' => $document])
                </div>
                <button type="button" class="btn-close m-0" aria-label="Close" wire:click="closeDocument"></button>
            </div>

            <div class="modal-body bg-light p-2 text-center" x-data="{ zoom: false }">
                @if ($document->isImage())
                    <img src="{{ $url }}" alt="{{ $document->type->label() }}"
                        :class="zoom ? 'mw-none' : 'img-fluid'"
                        :style="zoom ? 'max-width: none; width: 200%; cursor: zoom-out;' : 'cursor: zoom-in;'"
                        @click="zoom = ! zoom">
                    <p class="f-12 f-light mt-2 mb-0">Click the image to zoom.</p>
                @else
                    <iframe src="{{ $url }}" title="{{ $document->type->label() }}"
                        class="w-100 border-0 bg-white" style="height: 75vh;"></iframe>
                @endif
            </div>

            <div class="modal-footer flex-wrap">
                @if ($rejectingDocumentId === $document->id)
                    @include('admin::seller.kyc-reject-form')
                @else
                    @unless ($document->isVerified() || $document->isRejected())
                        <button type="button" class="btn btn-sm btn-outline-danger me-auto"
                            wire:click="askRejectDocument({{ $document->id }})" data-kyc-modal-reject>
                            Reject with reason
                        </button>
                    @endunless
                    @if ($document->isVerified())
                        <button type="button" class="btn btn-sm btn-link text-muted me-auto"
                            wire:click="toggleDocument({{ $document->id }})">
                            Unverify
                        </button>
                    @else
                        <button type="button" class="btn btn-primary" wire:click="verifyDocument({{ $document->id }})"
                            data-kyc-modal-verify>
                            Verify
                        </button>
                    @endif
                    <button type="button" class="btn btn-light" wire:click="closeDocument">Close</button>
                @endif
            </div>
        </div>
    </div>
</div>
