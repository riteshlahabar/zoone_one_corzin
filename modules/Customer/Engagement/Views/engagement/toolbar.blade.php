{{-- Search, sort and the CSV export, shared by every engagement
     list. Expects: $placeholder, $sorts (value => label) --}}
<div class="eg-toolbar">
    <input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ $placeholder }}"
        aria-label="{{ $placeholder }}">
    <select wire:model.live="sort" aria-label="Sort">
        @foreach ($sorts as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>
    {{ $slot ?? '' }}
    <div class="eg-exports">
        <span>Export</span>
        <button type="button" class="btn light" wire:click="export('csv')">CSV</button>
    </div>
</div>
