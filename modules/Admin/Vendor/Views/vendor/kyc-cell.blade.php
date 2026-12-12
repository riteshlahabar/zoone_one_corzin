@if ((int) $row->documents_count === 0)
    <span class="badge badge-light-secondary">None</span>
@elseif ((int) $row->unverified_documents_count > 0)
    <span class="badge badge-light-warning">{{ $row->unverified_documents_count }} to check</span>
@else
    <span class="badge badge-light-success">Verified</span>
@endif
