{{--
    The directory's "Refine your search" rail, from the <aside class="sidebar">
    of `zoone_one_vendor_store_listing.html`.

    The design's three groups were store category, business type and customer
    rating. Rating is gone — the domain has no reviews — and business type is
    replaced by fulfilment, which the sellers table actually records. Category
    is a single choice rather than the design's checkbox set, because the query
    filters one vertical at a time.

    None of these inputs is required, so none carries the red asterisk; each
    still renders its own message inline, in its own [data-field] wrapper.

    ?in=lodging lists a type that is under Service, so Service's radio carries
    that value and is chosen; pressing it once more shows all of Service.

    Expects: $verticals, $chosenType, $sortOptions (unused here), the component's filters
--}}
<aside class="sidebar">
    <h3>Refine your search</h3>

    <div class="filter-group" data-field="businessType">
        <b>Store category</b>
        <label class="check">
            <input type="radio" wire:model.live="businessType" value=""> All categories
        </label>
        @foreach ($verticals as $vertical)
            @php($value = $chosenType === $vertical->id ? $businessType : $vertical->id)
            <label class="check" wire:key="type-{{ $value }}">
                <input type="radio" wire:model.live="businessType" value="{{ $value }}"
                    @if ($value !== $vertical->id) wire:click="selectVertical('{{ $vertical->id }}')" @endif>
                {{ $vertical->name }}
            </label>
        @endforeach
        @error('businessType')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="filter-group" data-field="fulfilment">
        <b>How you get it</b>
        <label class="check">
            <input type="radio" wire:model.live="fulfilment" value=""> Any
        </label>
        <label class="check">
            <input type="radio" wire:model.live="fulfilment" value="delivery"> Store delivers to you
        </label>
        <label class="check">
            <input type="radio" wire:model.live="fulfilment" value="pickup"> Self Pickup
        </label>
        @error('fulfilment')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="filter-group" data-field="openNow">
        <b>Availability</b>
        <label class="check">
            <input type="checkbox" wire:model.live="openNow"> Open right now
        </label>
        @error('openNow')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <button type="button" class="clear" wire:click="clearFilters">Clear all filters</button>
</aside>
