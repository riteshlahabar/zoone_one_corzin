{{-- The search input inside x-panel.search-select and x-panel.filter-list, with
     its clear button. The scripts find both by their data attributes. --}}
@props(['noun'])
<div class="zo-search-box">
    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
    <input type="text" data-search-input placeholder="Search {{ $noun }}…" aria-label="Search {{ $noun }}"
        autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" {{ $attributes }}>
    <button type="button" data-search-clear aria-label="Clear search" title="Clear search" hidden>
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
    </button>
</div>
