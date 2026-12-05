{{-- Shown only once rows are ticked, so it never takes space it has not earned.
     Buttons carry the same data-crud-* confirm attributes as row actions. --}}
@php($selectedCount = $this->selectedCount())

@if ($config->bulkActions !== [] && $selectedCount > 0)
    <div class="alert alert-light-primary d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"
        role="status">
        <span class="fw-bold mb-0">
            {{ $selectedCount }} {{ Str::plural('row', $selectedCount) }} selected
        </span>

        <div class="d-flex gap-2 flex-wrap align-items-center">
            @foreach ($config->bulkActions as $action)
                <button type="button"
                    class="btn btn-{{ $action->variant }} btn-sm d-inline-flex align-items-center gap-1"
                    @if ($action->confirm)
                        data-crud-confirm
                        data-crud-title="{{ $action->confirmTitle }}"
                        data-crud-message="{{ $action->confirmMessage }}"
                        data-crud-button="{{ $action->confirmButton }}"
                        data-crud-method="bulkAction"
                        data-crud-action="{{ $action->key }}"
                    @else
                        wire:click="bulkAction('{{ $action->key }}')"
                    @endif
                    wire:loading.attr="disabled">
                    <i data-feather="{{ $action->icon }}" class="icon-14"></i>
                    {{ $action->label }}
                </button>
            @endforeach

            <button type="button" class="btn btn-link btn-sm text-decoration-none"
                wire:click="clearSelection">
                Clear selection
            </button>
        </div>
    </div>

    @if ($config->bulkView !== null)
        @include($config->bulkView, ['config' => $config])
    @endif
@endif
