{{-- KYC state for one seller row. --}}
@if ((int) $row->documents_count === 0)
    <span class="badge badge-light-warning">None uploaded</span>
@elseif ((int) $row->unverified_documents_count > 0)
    <span class="badge badge-light-warning">{{ $row->unverified_documents_count }} pending</span>
@else
    <span class="badge badge-light-success">Verified</span>
@endif
