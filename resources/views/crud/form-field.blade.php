{{-- One field. The red asterisk comes from Field::$required, and the inline
     message from the error bag, so docs/rules/validation.md is honoured here once. --}}
@php
    use App\Livewire\Crud\Config\FieldType;

    $model = $field->wireModel();
    // An image may bind to its own property (logo), so its errors are not under form.*.
    $errorKey = $field->view === 'crud.image-field' ? $this->imageFieldState($field->key)['model'] : $model;
    $hasError = $errors->has($errorKey);
    $id = 'field-' . $field->key;
@endphp
<div class="col-md-{{ $field->width }}" data-crud-field="{{ $field->key }}">
    @if ($field->type !== FieldType::Checkbox)
        <label class="form-label" for="{{ $id }}">
            {{ $field->label }}
            @if ($field->required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="visually-hidden">required</span>
            @endif
        </label>
    @endif

    <div @class(['input-group' => $field->prefix || $field->suffix]) @if ($field->wireIgnore) wire:ignore @endif>
        @if ($field->prefix)
            <span class="input-group-text">{{ $field->prefix }}</span>
        @endif

        @if ($field->searchNoun !== null)
            <x-panel.search-select :id="$id" :label="$field->label" :noun="$field->searchNoun" :options="$field->options"
                :placeholder="$field->placeholder ?? 'Select…'" :multiple="$field->type === FieldType::MultiSelect"
                :required="$field->required" :invalid="$hasError" :disabled="$field->disabled"
                :attributes="new \Illuminate\View\ComponentAttributeBag(['wire:model'.($field->live ? '.live' : '') => $model])" />
        @else
        @switch ($field->type)
            @case(FieldType::Select)
                <select id="{{ $id }}" class="form-select @error($model) is-invalid @enderror"
                    wire:model{{ $field->live ? '.live' : '' }}="{{ $model }}" @disabled($field->disabled)>
                    <option value="">{{ $field->placeholder ?? 'Select…' }}</option>
                    @foreach ($field->options as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            @break

            @case(FieldType::MultiSelect)
                <select id="{{ $id }}" class="form-select @error($model) is-invalid @enderror" multiple
                    size="6" wire:model{{ $field->live ? '.live' : '' }}="{{ $model }}" @disabled($field->disabled)>
                    @foreach ($field->options as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            @break

            @case(FieldType::Textarea)
                <textarea id="{{ $id }}" class="form-control @error($model) is-invalid @enderror"
                    rows="{{ $field->rows }}" placeholder="{{ $field->placeholder }}"
                    wire:model{{ $field->live ? '.live' : '' }}="{{ $model }}" @disabled($field->disabled)></textarea>
            @break

            @case(FieldType::RichText)
                <x-panel.rich-text :id="$id" :label="$field->label" :rows="$field->rows" :placeholder="$field->placeholder"
                    :value="(string) data_get($this, $model)" :required="$field->required" :invalid="$hasError" :disabled="$field->disabled"
                    :attributes="new \Illuminate\View\ComponentAttributeBag(['wire:model'.($field->live ? '.live' : '') => $model])" />
            @break

            @case(FieldType::Checkbox)
                <div class="form-check form-switch mt-4">
                    <input id="{{ $id }}" class="form-check-input @error($model) is-invalid @enderror"
                        type="checkbox" role="switch" wire:model{{ $field->live ? '.live' : '' }}="{{ $model }}"
                        @disabled($field->disabled)>
                    <label class="form-check-label" for="{{ $id }}">
                        {{ $field->label }}
                        @if ($field->required)
                            <span class="text-danger" aria-hidden="true">*</span>
                        @endif
                    </label>
                </div>
            @break

            @case(FieldType::File)
                {{-- File fields are images here: Upload, then locked to Replace. --}}
                @include('crud.image-upload-button', ['id' => $id, 'model' => $model,
                    'hasImage' => $field->hasImage, 'invalid' => $hasError, 'disabled' => $field->disabled])
            @break

            @case(FieldType::View)
                @include($field->view, ['field' => $field])
            @break

            @default
                <input id="{{ $id }}" type="{{ $field->type->inputType() }}"
                    class="form-control @error($model) is-invalid @enderror"
                    placeholder="{{ $field->placeholder }}"
                    @if ($field->step) step="{{ $field->step }}" @endif
                    @if ($field->type === FieldType::Money) min="0" @endif
                    wire:model{{ $field->live ? '.live' : '' }}="{{ $model }}" @disabled($field->disabled)>
        @endswitch
        @endif

        @if ($field->suffix)
            <span class="input-group-text">{{ $field->suffix }}</span>
        @endif
    </div>

    @error($errorKey)
        <div class="d-block invalid-feedback" id="{{ $id }}-error" data-crud-error>{{ $message }}</div>
    @enderror

    @if ($field->hint && ! $hasError)
        <small class="form-text f-light">{{ $field->hint }}</small>
    @endif

    @if ($field->below)
        @include($field->below['view'], ['field' => $field, ...$field->below['data']])
    @endif
</div>
