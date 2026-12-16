{{-- A read-only list of names, with a search box above it once it is too long to
     take in at a glance (zooneone-filter-list.js). Give it a wire:key that changes
     with its items: Livewire leaves the inside alone while someone is searching. --}}
@props(['items', 'noun', 'label', 'searchFrom' => 7])
<zo-filter-list {{ $attributes->class('zo-filter-list') }} data-noun="{{ $noun }}">
    <div wire:ignore>
        @if (count($items) >= $searchFrom)
            <x-panel.search-box :noun="$noun" />
            <span class="visually-hidden" role="status" data-search-status></span>
        @endif
        <ul aria-label="{{ $label }}" tabindex="0" data-filter-items>
            @foreach ($items as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
        <p class="zo-search-none" data-search-none hidden>No {{ $noun }} found</p>
    </div>
</zo-filter-list>
