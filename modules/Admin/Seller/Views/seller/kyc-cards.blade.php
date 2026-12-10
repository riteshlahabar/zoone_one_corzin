{{-- KYC documents as a card grid, one card per SellerDocumentType.
     Expects: $seller, $kycCards (from ReviewsKycDocuments::kycCards), $viewing. --}}
<div class="card" data-kyc-cards>
    <div class="card-header pb-0">
        <h5 class="mb-0">KYC documents</h5>
        <p class="f-light mb-0">
            <span class="text-danger">*</span> required for approval. Open a document to check it here.
        </p>
    </div>
    <div class="card-body">
        <div class="row g-3">
            @foreach ($kycCards as $card)
                <div class="col-sm-6 col-xxl-4" wire:key="kyc-card-{{ $card['type']->value }}">
                    @include('admin::seller.kyc-card', [
                        'type' => $card['type'],
                        'document' => $card['document'],
                        'required' => $card['required'],
                    ])
                </div>
            @endforeach
        </div>
    </div>
</div>

@if ($viewing)
    @include('admin::seller.kyc-viewer-modal', ['document' => $viewing])
@endif
