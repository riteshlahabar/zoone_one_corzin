{{-- Customers who came without booking, on one slot of today. Expects $slot, $time and $place (WalkInSlot). --}}
@php
    $count = $place->walkIns->count();
    $refusal = $place->refusal();
    $add = "walkIn({$slot->id}, true)";
    $undo = "walkIn({$slot->id}, false)";
@endphp
@if ($count > 0)
    <span class="badge badge-light-warning text-dark">{{ $count }} {{ $count === 1 ? 'walk-in' : 'walk-ins' }}</span>
@endif
<div class="d-flex flex-wrap gap-2 mt-1">
    {{-- The reason sits on the span: a switched-off button shows no title. --}}
    <span @if ($refusal !== null) title="{{ $refusal }}" @endif>
        <button type="button" @class(['btn', 'btn-sm', 'px-3', 'btn-outline-primary' => $refusal === null, 'btn-light' => $refusal !== null]) wire:click="{{ $add }}"
            wire:loading.attr="disabled" wire:target="{{ $add }}" @disabled($refusal !== null) aria-label="Walk-in at {{ $time }}"><i class="fa-solid fa-person-walking" aria-hidden="true"></i> Walk-in</button>
    </span>
    @if ($place->undoRefusal() === null)
        <button type="button" class="btn btn-outline-dark btn-sm px-3" wire:click="{{ $undo }}" wire:loading.attr="disabled" wire:target="{{ $undo }}" aria-label="Undo one walk-in at {{ $time }}">Undo</button>
    @endif
</div>
