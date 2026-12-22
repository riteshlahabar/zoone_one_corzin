{{-- Several choices as tick boxes, which stay usable on a phone where a multiple
     select does not. Expects: $field with its options. --}}
@php($model = $field->wireModel())
<div class="row g-2" role="group" aria-label="{{ $field->label }}" id="field-{{ $field->key }}" tabindex="-1">
    @forelse ($field->options as $value => $label)
        @php($hint = \App\Enums\StaffPermission::tryFrom((string) $value)?->hint())
        <div class="col-12 col-md-6 col-xl-4" wire:key="{{ $field->key }}-{{ $value }}">
            <label class="border rounded p-3 h-100 w-100 d-flex gap-2 mb-0" for="{{ $field->key }}-{{ $value }}">
                <input id="{{ $field->key }}-{{ $value }}" type="checkbox" class="form-check-input flex-shrink-0 {{ $errors->has($model) || $errors->has($model.'.*') ? 'is-invalid' : 'border-secondary' }}"
                    value="{{ $value }}" wire:model="{{ $model }}">
                <span class="min-w-0">
                    <span class="d-block f-w-600 text-break">{{ $label }}</span>
                    @if ($hint)
                        <span class="d-block f-12 f-light">{{ $hint }}</span>
                    @endif
                </span>
            </label>
        </div>
    @empty
        <p class="f-light mb-0">You have no store yet. Add a store first, then add staff for it.</p>
    @endforelse
</div>
@error($model.'.*')
    <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
@enderror
