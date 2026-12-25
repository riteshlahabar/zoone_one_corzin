{{-- The Active / Inactive switch of one room type. Expects: $row (LodgingRoomType) --}}
@php($call = 'setActive('.(int) $row->id.', '.($row->is_active ? 'false' : 'true').')')
<div class="form-check form-switch mb-0">
    <input type="checkbox" class="form-check-input" role="switch" id="active-{{ $row->id }}"
        wire:key="active-{{ $row->id }}-{{ $row->is_active ? 1 : 0 }}"
        wire:click="{{ $call }}" wire:loading.attr="disabled" wire:target="setActive"
        aria-label="{{ $row->name }}: active" @checked($row->is_active)>
    <label class="form-check-label f-12 text-nowrap" for="active-{{ $row->id }}">{{ $row->is_active ? 'Active' : 'Inactive' }}</label>
</div>
