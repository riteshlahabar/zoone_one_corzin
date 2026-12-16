@if ($row->isOnSale())
    <span class="badge badge-light-success">On sale</span>
@else
    <span class="badge badge-light-warning">{{ ucfirst($row->offSaleReason()) }}</span>
@endif
