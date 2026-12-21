{{-- The Active switch of one staff user. Expects: $row --}}
<div class="form-check form-switch mb-0">
    <input type="checkbox" class="form-check-input" role="switch" wire:key="active-{{ $row->id }}-{{ $row->is_active ? 1 : 0 }}"
        wire:click="toggleActive({{ (int) $row->id }})" wire:loading.attr="disabled" wire:target="toggleActive"
        aria-label="{{ $row->name }}: active" @checked($row->is_active)>
</div>
