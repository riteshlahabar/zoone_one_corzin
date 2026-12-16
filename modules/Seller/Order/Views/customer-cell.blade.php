{{-- Incoming queue's customer cell. return_notice is set by IncomingOrders for
     the rows of this page: a number only, never another store's details. --}}
{{ $column->display($row) }}
@if ($row->return_notice)
    <span class="badge badge-light-warning d-block mt-1 text-start text-wrap" data-return-notice>
        <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>{{ $row->return_notice }}
    </span>
@endif
