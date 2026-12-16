{{-- One column's value for one row. Expects: $column, $row --}}
@php use App\Livewire\Crud\Config\ColumnFormat; @endphp
@switch ($column->format)
    @case(ColumnFormat::Badge)
        <span class="badge badge-light-{{ $column->badgeColour($row) }}">
            {{ $column->display($row) }}
        </span>
    @break

    @case(ColumnFormat::Boolean)
        @if ($column->valueFrom($row))
            <span class="badge badge-light-success">Yes</span>
        @else
            <span class="badge badge-light-secondary">No</span>
        @endif
    @break

    @case(ColumnFormat::View)
        @include($column->view, ['row' => $row, 'column' => $column])
    @break

    @default
        @if ($column->clamped)
            <span class="crud-clamp" title="{{ $column->display($row) }}">{{ $column->display($row) }}</span>
        @else
            {{ $column->display($row) }}
        @endif
@endswitch
