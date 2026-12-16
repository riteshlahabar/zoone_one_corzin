{{-- Why this row will or will not sell, in one cell. Item::offSaleReason()
     is the single source, so the board cannot disagree with the storefront. --}}
@if ($row->isOnSale())
    <span class="badge badge-light-success">On sale</span>
@else
    <span class="badge badge-light-{{ $row->is_stock_blocked ? 'danger' : 'warning' }}">
        {{ $row->offSaleReason() }}
    </span>
@endif
