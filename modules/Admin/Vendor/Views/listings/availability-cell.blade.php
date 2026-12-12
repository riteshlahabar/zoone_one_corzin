@if ($row->isSellable())
    <span class="badge badge-light-success">On sale</span>
@else
    <span class="badge badge-light-warning">{{ ucfirst($row->unavailableReason()) }}</span>
@endif
