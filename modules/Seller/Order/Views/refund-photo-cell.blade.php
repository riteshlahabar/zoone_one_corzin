@if ($row->photo_path)
    <a href="{{ route('seller.order.refund-photo', ['id' => $row->id]) }}" aria-label="View photo" data-viewer="Customer’s photo — request #{{ $row->id }}">View</a>
@else
    <span class="f-light">—</span>
@endif
