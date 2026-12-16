{{-- The item / service form's Subcategory: only the subcategories of the
     store's registered marketplace category (PicksSubcategory). Sellers do
     not create subcategories; ZooneOne adds them on request. --}}
@php($choices = $this->subcategoryChoices())
@php($categoryName = $this->storeCategoryName())

@if ($choices === [])
    <div id="field-category_id" tabindex="-1"
        class="alert alert-light-warning mb-0 @error('form.category_id') border border-danger @enderror">
        @if ($categoryName)
            There are no subcategories under <b>{{ $categoryName }}</b> yet. Please contact ZooneOne to add one.
        @else
            Your store has no marketplace category yet. Please contact ZooneOne.
        @endif
    </div>
@else
    <x-panel.search-select id="field-category_id" label="Subcategory" noun="subcategory" :options="$choices"
        placeholder="Choose…" required :invalid="$errors->has('form.category_id')" wire:model.live="form.category_id" />
    <small class="form-text f-light d-block">
        @unless ($this->choosesAcrossCategories())Category: {{ $categoryName }}.@endunless
        Need another subcategory? Contact ZooneOne.
    </small>
@endif
