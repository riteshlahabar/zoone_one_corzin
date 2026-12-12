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
    <select id="field-category_id" class="form-select @error('form.category_id') is-invalid @enderror"
        wire:model.live="form.category_id">
        <option value="">Choose…</option>
        @foreach ($choices as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>
    <small class="form-text f-light d-block">
        Category: {{ $categoryName }}. Need another subcategory? Contact ZooneOne.
    </small>
@endif
