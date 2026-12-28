{{-- The subcategory's specifications, set up by ZooneOne (HandlesItemAttributes). --}}
@php($definitions = $this->attributeDefinitions())
@php($stale = $this->staleAttributeNames())

<div class="row g-3">
    @foreach ($definitions as $attribute)
        @php($key = 'attrs.' . $attribute->id)
        @php($id = 'attr-' . $attribute->id)
        @php($type = $attribute->input_type->value)
        <div class="col-md-{{ $type === 'textarea' || $type === 'multi_select' ? 12 : 4 }}" data-crud-field="{{ $key }}"
            wire:key="attr-{{ $attribute->id }}">
            <label class="form-label" for="{{ $id }}">
                {{ $attribute->name }}
                @if ($attribute->is_required)<span class="text-danger" aria-hidden="true">*</span>@endif
            </label>
            @switch ($type)
                @case('dropdown')
                    <select id="{{ $id }}" class="form-select @error($key) is-invalid @enderror" wire:model="{{ $key }}">
                        <option value="">Choose…</option>
                        @foreach ($attribute->options as $option)
                            <option value="{{ $option->id }}">{{ $option->value }}</option>
                        @endforeach
                    </select>
                @break
                @case('multi_select')
                    <div id="{{ $id }}" class="d-flex flex-wrap gap-3 @error($key) border border-danger rounded p-2 @enderror">
                        @foreach ($attribute->options as $option)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="{{ $id }}-{{ $option->id }}"
                                    value="{{ $option->id }}" wire:model="{{ $key }}">
                                <label class="form-check-label" for="{{ $id }}-{{ $option->id }}">{{ $option->value }}</label>
                            </div>
                        @endforeach
                    </div>
                @break
                @case('yes_no')
                    <select id="{{ $id }}" class="form-select @error($key) is-invalid @enderror" wire:model="{{ $key }}">
                        <option value="">Choose…</option>
                        <option value="yes">Yes</option>
                        <option value="no">No</option>
                    </select>
                @break
                @case('textarea')
                    <textarea id="{{ $id }}" rows="3" class="form-control @error($key) is-invalid @enderror"
                        wire:model="{{ $key }}"></textarea>
                @break
                @default
                    <input id="{{ $id }}" type="{{ $type === 'number' ? 'number' : 'text' }}"
                        @if ($type === 'number') step="any" @endif
                        class="form-control @error($key) is-invalid @enderror" wire:model="{{ $key }}">
            @endswitch
            @error($key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @error($key . '.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    @endforeach

    @if ($stale !== [])
        <div class="col-12" data-crud-field="removeStaleAttributes">
            <div class="alert alert-light-warning mb-0">
                {{ $this->noSubcategoryChosen() ? 'These saved details belong to the subcategory you took off:' : 'These saved details do not apply to the chosen subcategory or product type:' }}
                <b>{{ implode(', ', $stale) }}</b>.
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="removeStaleAttributes" wire:model="removeStaleAttributes">
                    <label class="form-check-label" for="removeStaleAttributes">Remove them when I save</label>
                </div>
                @error('removeStaleAttributes')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
    @endif
</div>
