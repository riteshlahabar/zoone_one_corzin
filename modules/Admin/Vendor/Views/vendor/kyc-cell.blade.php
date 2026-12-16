{{-- KYC state for one vendor row. A required paper the vendor deleted is named
     as missing, so the others being verified never reads as "Verified". --}}
@php
    $missing = ! $row->relationLoaded('documents') ? 0 : count(array_filter(
        app(\App\Support\KycRequirement::class)->requiredFor($row),
        fn (\App\Enums\SellerDocumentType $type): bool => ! $row->documents->contains(fn ($document) => $document->type === $type),
    ));
@endphp
@if ((int) $row->documents_count === 0)
    <span class="badge badge-light-secondary">None</span>
@else
    @if ((int) $row->unverified_documents_count > 0)
        <span class="badge badge-light-warning">{{ $row->unverified_documents_count }} to check</span>
    @elseif ($missing === 0)
        <span class="badge badge-light-success">Verified</span>
    @endif
    @if ($missing > 0)
        <span class="badge badge-light-danger">{{ $missing }} missing</span>
    @endif
@endif
