{{-- The two ticks of what customers may book in a slot. Expects $model (the
     Livewire array), $prefix (for ids) and $invalid. --}}
<div class="d-flex flex-wrap gap-3" role="group" aria-labelledby="{{ $prefix }}s-label">
    @foreach (\App\TableBooking\TableSlotOptions::LABELS as $value => $label)
        <div class="form-check mb-0">
            <input id="{{ $prefix }}-{{ $value }}" type="checkbox" value="{{ $value }}" @class(['form-check-input', 'is-invalid' => $invalid]) wire:model.live="{{ $model }}">
            <label class="form-check-label" for="{{ $prefix }}-{{ $value }}">{{ $label }}</label>
        </div>
    @endforeach
</div>
<div class="form-text">Tick at least one. Table only: the customer pays the table's charge. Table + order food now: no table charge; the food is paid online.</div>
