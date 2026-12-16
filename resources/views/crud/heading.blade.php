{{-- One column's name in the header, as a sort button when it can sort.
     Expects: $column, $sortColumn, $sortDirection --}}
@if ($column->sortable)
    <button type="button"
        class="btn btn-link p-0 text-decoration-none fw-bold text-dark d-inline-flex align-items-center gap-1"
        wire:click="sortBy('{{ $column->key }}')">
        {{ $column->label }}
        @if ($sortColumn === $column->key)
            <i class="fa-solid {{ $sortDirection === 'asc' ? 'fa-chevron-up' : 'fa-chevron-down' }} f-12"
                aria-hidden="true"></i>
        @endif
    </button>
@else
    {{ $column->label }}
@endif
