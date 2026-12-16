{{-- The table itself. Highlighted header, sortable columns, empty state.
     Money and dates come from Column::display(), so the rules are obeyed once.
     A column set ->under() another shares its cell, and the actions column stays
     in view while the rest scrolls, so the buttons are always reachable. --}}
@php
    $columns = $config->visibleColumns();
@endphp
<div class="table-responsive crud-scroll">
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
                        @include('crud.heading', ['column' => $column])
                        @foreach ($config->columnsUnder($column->key) as $stacked)
                            <div class="crud-heading-under">@include('crud.heading', ['column' => $stacked])</div>
                        @endforeach
                    </th>
                @endforeach

                @if ($config->rowActions !== [])
                    <th scope="col" class="text-end crud-pinned">Actions</th>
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
                        <td class="text-{{ $column->align }} crud-{{ strtolower($column->format->name) }}">
                            @include('crud.cell', ['column' => $column])
                            @foreach ($config->columnsUnder($column->key) as $stacked)
                                @continue(! $stacked->hasValue($row))
                                <div class="crud-under">@if ($stacked->caption){{ $stacked->caption }} @endif @include('crud.cell', ['column' => $stacked])</div>
                            @endforeach
                        </td>
                    @endforeach

                    @if ($config->rowActions !== [])
                        <td class="text-end crud-pinned">
                            <div class="action crud-row-actions" role="group">
                                @foreach ($config->rowActions as $action)
                                    @continue(! $action->visibleFor($row))
                                    <button type="button"
                                        class="crud-row-action crud-row-action-{{ $action->key }}"
                                        title="{{ $action->label }}"
                                        aria-label="{{ $action->label }}"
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
                                        <i class="fa-solid {{ $action->fontAwesomeIcon() }}"></i>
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
                        class="f-light">
                        {{ $config->emptyMessage }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
