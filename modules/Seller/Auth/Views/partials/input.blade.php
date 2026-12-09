{{-- One required text input in the vendor card: label with red *, inline error. --}}
<div class="field">
    <label for="{{ $id }}">{{ $label }} <span class="req">*</span></label>
    <input id="{{ $id }}" data-field="{{ $name }}" type="{{ $type ?? 'text' }}" class="@error($name) is-invalid @enderror"
        required wire:model="{{ $name }}" placeholder="{{ $placeholder ?? '' }}" autocomplete="{{ $autocomplete ?? 'off' }}">
    @error($name)<div class="err">{{ $message }}</div>@enderror
</div>
