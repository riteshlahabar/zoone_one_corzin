{{-- The item / service form's Category: the store's own categories of this
     kind only. With none yet, a link to create one; the save is refused on
     this field until one exists. --}}
@php($choices = $this->sellerCategoryChoices())

@if ($choices === [])
    <div id="field-seller_category_id" tabindex="-1"
        class="alert alert-light-warning mb-0 @error('form.seller_category_id') border border-danger @enderror">
        Create a {{ $this->sellerCategoryNoun() }} first.
        <a href="{{ $this->sellerCategoryCreateUrl() }}" class="f-w-600" wire:navigate>
            Add a {{ $this->sellerCategoryNoun() }}
        </a>
    </div>
@else
    <select id="field-seller_category_id" class="form-select @error('form.seller_category_id') is-invalid @enderror"
        wire:model="form.seller_category_id">
        <option value="">Choose…</option>
        @foreach ($choices as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>
    <small class="form-text f-light d-block">
        Your own categories.
        <a href="{{ $this->sellerCategoryCreateUrl() }}" wire:navigate>Add another</a>
    </small>
@endif
