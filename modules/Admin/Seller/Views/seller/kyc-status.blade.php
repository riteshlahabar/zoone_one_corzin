{{-- Status badge for one KYC card. Expects: $document (?SellerDocument). --}}
@if ($document === null)
    <span class="badge badge-light-secondary" data-kyc-status="missing">Not uploaded</span>
@elseif ($document->isVerified())
    <span class="badge badge-light-success" data-kyc-status="verified">Verified</span>
@elseif ($document->isRejected())
    <span class="badge badge-light-danger" data-kyc-status="rejected">Rejected</span>
    <span class="d-block f-12 text-danger mt-1">{{ $document->rejection_reason }}</span>
@else
    <span class="badge badge-light-warning" data-kyc-status="pending">{{ $document->statusLabel() }}</span>
@endif
