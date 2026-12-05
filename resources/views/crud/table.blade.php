{{-- The table itself. Highlighted header, sortable columns, empty state.
     Money and dates come from Column::display(), so the rules are obeyed once. --}}
@php
    use App\Livewire\Crud\Config\ColumnFormat;

    $columns = $config->visibleColumns();
@endphp
<div class="table-responsive">
    <table class="table table-hover table-bordernone align-middle mb-0">
        <thead class="table-light">
            <tr>
                @if ($config->bulkActions !== [])
                    <th scope="col" class="text-center" style="width:2.5rem">
                        <input type="checkbox" class="form-check-input mt-0" wire:model.live="selectPage"
                            aria-label="Select every row on this page">
                    </th>
                @endif

                @foreach ($columns as $column)
                    <th scope="col" class="text-{{ $column->align }}">
                        @if ($column->sortable)
                            <button type="button"
                                class="btn btn-link p-0 text-decoration-none fw-bold text-dark d-inline-flex align-items-center gap-1"
                                wire:click="sortBy('{{ $column->key }}')">
                                {{ $column->label }}
                                @if ($sortColumn === $column->key)
                                    <i data-feather="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}"
                                        class="icon-14"></i>
                                @else
                                    <i data-feather="minus" class="icon-14 f-light"></i>
                                @endif
                            </button>
                        @else
                            {{ $column->label }}
                        @endif
                    </th>
                @endforeach

                @if ($config->rowActions !== [])
                    <th scope="col" class="text-end">Actions</th>
                @endif
            </tr>
        </thead>

        <tbody>
            @forelse ($rows as $row)
                <tr wire:key="row-{{ $row->getKey() }}">
                    @if ($config->bulkActions !== [])
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input mt-0" wire:model.live="selected"
                                value="{{ $row->getKey() }}"
                                aria-label="Select this row">
                        </td>
                    @endif

                    @foreach ($columns as $column)
                        <td class="text-{{ $column->align }}">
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
                                    {{ $column->display($row) }}
                            @endswitch
                        </td>
                    @endforeach

                    @if ($config->rowActions !== [])
                        <td class="text-end">
                            <div class="btn-group btn-group-sm" role="group">
                                @foreach ($config->rowActions as $action)
                                    <button type="button"
                                        class="btn btn-outline-{{ $action->variant }} d-inline-flex align-items-center gap-1"
                                        title="{{ $action->label }}"
                                        @if ($action->confirm)
                                            data-crud-confirm
                                            data-crud-title="{{ $action->confirmTitle }}"
                                            data-crud-message="{{ $action->confirmMessage }}"
                                            data-crud-button="{{ $action->confirmButton }}"
                                            data-crud-action="{{ $action->key }}"
                                            data-crud-id="{{ $row->getKey() }}"
                                        @else
                                            wire:click="rowAction('{{ $action->key }}', {{ $row->getKey() }})"
                                        @endif>
                                        <i data-feather="{{ $action->icon }}" class="icon-14"></i>
                                    </button>
                                @endforeach
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td
                        colspan="{{ count($columns) + ($config->rowActions !== [] ? 1 : 0) + ($config->bulkActions !== [] ? 1 : 0) }}"
                        class="text-center py-5">
                        <i data-feather="inbox" class="mb-2 f-light"></i>
                        <p class="mb-0 f-light">{{ $config->emptyMessage }}</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
