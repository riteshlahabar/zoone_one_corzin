{{-- Point 69: a listing ZooneOne deactivated says so, with the reason it gave. --}}
@if ($row->is_stock_blocked)
    <span class="badge badge-light-danger">Deactivated by ZooneOne</span>
    @if (filled($row->status_reason))<div class="f-12 f-light mt-1" style="max-width:220px">{{ $row->status_reason }}</div>@endif
@else
    <span class="f-light">—</span>
@endif
