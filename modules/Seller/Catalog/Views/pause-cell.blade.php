{{-- The seller's Active / Paused switch of one product or dish. Locked while
     ZooneOne has deactivated the row: its message and reason sit under the status. --}}
@if ($row->kind === \App\Enums\ItemKind::Product)
    @php($locked = (bool) $row->is_stock_blocked)
    <div class="form-check form-switch mb-0" @if ($locked) title="Deactivated by ZooneOne: only ZooneOne can switch it back on" @endif>
        <input type="checkbox" class="form-check-input" role="switch" id="pause-{{ $row->id }}"
            wire:key="pause-{{ $row->id }}-{{ $row->is_paused ? 1 : 0 }}-{{ (int) $locked }}"
            wire:click="togglePause({{ (int) $row->id }})" wire:loading.attr="disabled" wire:target="togglePause"
            aria-label="{{ $row->name }}: active" @checked(! $row->is_paused) @disabled($locked)>
        <label class="form-check-label f-12 text-nowrap" for="pause-{{ $row->id }}">{{ $row->is_paused ? 'Paused' : 'Active' }}</label>
    </div>
    @if ($locked)
        <div class="f-12 text-danger mt-1 text-nowrap"><i class="fa-solid fa-lock" aria-hidden="true"></i> Locked by ZooneOne</div>
    @endif
@endif
