{{--
    The search box over the cards on /stores/{id}: this store's own listings
    only, not the site search. The field of /stores, styled by profile-shelf-css.

    Expects: $listingNoun, and `search` on the component.
--}}
@php($listings = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::plural($listingNoun)))
<div class="shelfsearch" data-field="search">
    <label class="sr-only" for="shelfSearch">Search {{ $listings }} of this store</label>
    <div class="shelfsearchbox">
        <input id="shelfSearch" type="search" maxlength="80"
            wire:model.live.debounce.500ms="search"
            placeholder="Search {{ $listings }}...">
        <span wire:loading wire:target="search">Searching&hellip;</span>
    </div>
    @error('search')
        <span class="field-error">{{ $message }}</span>
    @enderror
</div>
