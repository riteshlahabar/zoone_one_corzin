@if ($row->photo_path)
    <a href="{{ route('seller.order.refund-photo', ['id' => $row->id]) }}" target="_blank" rel="noopener">View</a>
@else
    <span class="f-light">—</span>
@endif
