{{-- One switch per admin category the store may sell in. --}}
<div id="field-category_ids" tabindex="-1"
    class="d-flex flex-wrap gap-3 @error('form.category_ids') border border-danger rounded p-2 @enderror">
    @forelse ($this->categoryChoices() as $id => $name)
        <div class="form-check form-switch">
            <input id="mc-{{ $id }}" class="form-check-input" type="checkbox" role="switch"
                value="{{ $id }}" wire:model="form.category_ids">
            <label class="form-check-label" for="mc-{{ $id }}">{{ $name }}</label>
        </div>
    @empty
        <span class="f-light">ZooneOne has no active categories for your store type yet.</span>
    @endforelse
</div>
