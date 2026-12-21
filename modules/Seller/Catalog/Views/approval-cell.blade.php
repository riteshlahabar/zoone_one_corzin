{{-- Under the status in the catalog: why ZooneOne refused the product or its last change. --}}
@if (filled($row->rejection_reason))
    <div class="f-12 text-danger mt-1 text-break" style="max-width:220px">{{ $row->rejection_reason }}</div>
@endif
