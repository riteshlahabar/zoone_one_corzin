{{-- A date input that reads dd/mm/yyyy in every browser: the browser's own text is hidden under it.
     Expects: $field, $label, $value (Y-m-d), $min --}}
<div @class(['field', 'is-invalid' => $errors->has($field)]) data-field="{{ $field }}">
    <label for="{{ $field }}">{{ $label }} <span class="req">*</span></label>
    <span class="datebox" x-data>
        <b aria-hidden="true" x-text="$wire.{{ $field }} ? $wire.{{ $field }}.split('-').reverse().join('/') : 'dd/mm/yyyy'">{{ \App\Support\IstDate::date(\App\Support\IstDate::tryParse($value)) ?: 'dd/mm/yyyy' }}</b>
        <input type="date" id="{{ $field }}" min="{{ $min->format('Y-m-d') }}" wire:model="{{ $field }}" x-on:click="$el.showPicker?.()"
            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
    </span>
    @error($field)<span class="field-error" id="{{ $field }}-error" role="alert">{{ $message }}</span>@enderror
</div>
