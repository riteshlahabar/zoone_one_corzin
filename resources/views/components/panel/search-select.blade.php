{{-- A dropdown with a search box in its open list, for long lists such as categories.

     The real select stays in the page and stays the field: wire:model, the id,
     the options and the error class are on it, and Livewire redraws it as usual.
     zooneone-search-select.js hides it, draws the list from its options and
     writes the choice back. Without the script the plain select is shown.

     noun: what one option is called ("category"). multiple: several can be ticked.
     wire:model and any other attribute land on the select. --}}
@props([
    'id', 'label', 'noun', 'options', 'placeholder' => null, 'multiple' => false,
    'required' => false, 'invalid' => false, 'disabled' => false, 'small' => false,
])
<zo-search-select class="zo-select" wire:key="search-select-{{ $id }}-{{ md5($label) }}" data-noun="{{ $noun }}" data-empty="{{ $placeholder }}">
    <div wire:ignore data-select-ui>
        <button type="button" id="{{ $id }}-toggle" data-select-toggle @class(['form-select', 'form-select-sm' => $small])
            aria-haspopup="listbox" aria-expanded="false" aria-describedby="{{ $id }}-error">
            <span class="visually-hidden">{{ $label }}{{ $required ? ', required' : '' }}: </span><span data-select-value>{{ $placeholder }}</span>
        </button>
        <div class="zo-select-panel" popover="manual" data-select-panel>
            <x-panel.search-box :noun="$noun" role="combobox" aria-expanded="true" aria-autocomplete="list" aria-controls="{{ $id }}-list" />
            <div class="zo-select-list" id="{{ $id }}-list" role="listbox" aria-label="{{ $label }}" @if ($multiple) aria-multiselectable="true" @endif data-select-list></div>
            <p class="zo-search-none" data-search-none hidden>No {{ $noun }} found</p>
            <span class="visually-hidden" role="status" data-search-status></span>
        </div>
    </div>
    <select id="{{ $id }}" {{ $attributes->class(['form-select', 'form-select-sm' => $small, 'is-invalid' => $invalid]) }}
        @if ($multiple) multiple size="6" @endif @disabled($disabled)>
        @if (! $multiple && $placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
        @endforeach
    </select>
</zo-search-select>
