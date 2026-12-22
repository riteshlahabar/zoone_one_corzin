{{-- Why this row will or will not sell, in one cell. Item::offSaleReason()
     is the single source, so the board cannot disagree with the storefront. --}}
@if ($row->isOnSale())
    <span class="badge badge-light-success">On sale</span>
@else
    <span class="badge badge-light-{{ $row->is_stock_blocked ? 'danger' : 'warning' }}">
        {{-- Food has no stock to be out of: its word is "Not available". --}}
        {{ $row->is_stock_blocked || ! $row->status->canSell() || $row->isPaused() ? $row->offSaleReason() : ucfirst($this->words()->unavailable) }}
    </span>
@endif
