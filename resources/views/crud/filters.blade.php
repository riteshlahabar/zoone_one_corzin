{{-- Search box plus one control per declared filter. --}}
<div class="row g-2 align-items-end mb-3 crud-filters">
    <div class="col-md-4">
        <label class="form-label f-light f-12 mb-1">Search</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-magnifying-glass f-12" aria-hidden="true"></i></span>
            <input type="search" class="form-control" wire:model.live.debounce.400ms="search"
                placeholder="{{ $config->searchPlaceholder }}">
        </div>
    </div>

    @foreach ($config->filters as $filter)
        @if ($filter->type === \App\Livewire\Crud\Config\FilterType::DateRange)
            <div class="col-md-3">
                <label class="form-label f-light f-12 mb-1">{{ $filter->label }} from</label>
                <input type="date" class="form-control"
                    wire:model.live="filters.{{ $filter->key }}.from">
            </div>
            <div class="col-md-3">
                <label class="form-label f-light f-12 mb-1">{{ $filter->label }} to</label>
                <input type="date" class="form-control" wire:model.live="filters.{{ $filter->key }}.to">
            </div>
        @elseif ($filter->type === \App\Livewire\Crud\Config\FilterType::Text)
            <div class="col-md-3">
                <label class="form-label f-light f-12 mb-1">{{ $filter->label }}</label>
                <input type="text" class="form-control" wire:model.live.debounce.400ms="filters.{{ $filter->key }}">
            </div>
        @elseif ($filter->searchNoun !== null)
            <div class="col-md-3">
                <label class="form-label f-light f-12 mb-1" for="filter-{{ $filter->key }}">{{ $filter->label }}</label>
                <x-panel.search-select :id="'filter-'.$filter->key" :label="$filter->label" :noun="$filter->searchNoun"
                    :options="$filter->options" :placeholder="$filter->placeholder" wire:model.live="filters.{{ $filter->key }}" />
            </div>
        @else
            <div class="col-md-3">
                <label class="form-label f-light f-12 mb-1">{{ $filter->label }}</label>
                <select class="form-select" wire:model.live="filters.{{ $filter->key }}">
                    <option value="">{{ $filter->placeholder }}</option>
                    @foreach ($filter->options as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    @endforeach

    <div class="col-md-2">
        <button type="button" class="btn btn-light w-100" wire:click="clearFilters"
            @disabled(! $this->hasActiveFilters())>
            Clear
        </button>
    </div>
</div>
