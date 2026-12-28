{{-- The item / service form's Subcategory: only the subcategories of the
     store's registered marketplace category (PicksSubcategory). Optional
     unless the product has variations. Sellers do not create subcategories;
     ZooneOne adds them on request. --}}
@php($choices = $this->subcategoryChoices())
@php($categoryName = $this->storeCategoryName())
@php($noun = $this->words()->noun)

@if ($choices === [])
    <div id="field-category_id" tabindex="-1"
        class="alert alert-light-{{ $field->required || ! $categoryName ? 'warning' : 'secondary' }} mb-0 @error('form.category_id') border border-danger @enderror">
        @if (! $categoryName)
            Your store has no marketplace category yet. Please contact ZooneOne.
        @elseif ($field->required)
            There are no subcategories under <b>{{ $categoryName }}</b> yet. Please contact ZooneOne to add one.
        @else
            There are no subcategories under <b>{{ $categoryName }}</b> yet. This {{ $noun }} is listed under {{ $categoryName }}.
        @endif
    </div>
@else
    <x-panel.search-select id="field-category_id" label="Subcategory" noun="subcategory" :options="$choices"
        :placeholder="$field->required ? 'Choose…' : 'No subcategory'" :required="$field->required"
        :invalid="$errors->has('form.category_id')" wire:model.live="form.category_id" />
    <small class="form-text f-light d-block">
        @if ($gone = $this->switchedOffSubcategory())
            Its subcategory <b>{{ $gone }}</b> is switched off now. {{ $field->required ? 'Choose another.' : "Choose another, or save to list it under {$categoryName}." }}
        @elseif (! $field->required && $categoryName)
            Optional. Without a subcategory, the {{ $noun }} is listed under {{ $categoryName }}.
        @elseif (! $this->choosesAcrossCategories())
            Category: {{ $categoryName }}.
        @endif
        Need another subcategory? Contact ZooneOne.
    </small>
@endif
