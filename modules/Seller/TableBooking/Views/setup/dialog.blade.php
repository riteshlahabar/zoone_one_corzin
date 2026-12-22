{{-- Edit, delete or on/off for one slot. Drawn by Livewire, not Bootstrap JS,
     so it survives re-renders. Expects $slot, $day, $task, $activeTables. --}}
@php
    $date = \App\Support\IstDate::date($day);
    $verb = match ($task) {
        'edit' => 'Edit',
        'delete' => 'Delete',
        default => $slot->is_active ? 'Switch off' : 'Switch on',
    };
@endphp
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="slot-dialog-title"
    style="background: rgba(0, 0, 0, .5);" wire:keydown.escape="closeTask" x-data x-init="$el.focus()">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" wire:submit="applyTask" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="slot-dialog-title">{{ $verb }} the {{ $slot->rangeLabel() }} slot</h5>
                <button type="button" class="btn-close" aria-label="Close" wire:click="closeTask"></button>
            </div>
            <div class="modal-body">
                @if ($slot->repeats())
                    <p class="mb-2">This slot repeats every {{ $slot->weekdayLabel() }}. Change it on:</p>
                    <div class="form-check">
                        <input id="slot-scope-date" type="radio" class="form-check-input" value="date" wire:model="scope">
                        <label class="form-check-label" for="slot-scope-date">This date only ({{ $date }})</label>
                    </div>
                    <div class="form-check mb-3">
                        <input id="slot-scope-week" type="radio" class="form-check-input" value="week" wire:model="scope">
                        <label class="form-check-label" for="slot-scope-week">Every {{ $slot->weekdayLabel() }}</label>
                    </div>
                    @if ($task === 'edit' || ($task === 'toggle' && ! $slot->is_active))
                        <p class="f-light">Dates you changed on their own keep their own setting.</p>
                    @elseif ($task === 'delete')
                        <p class="f-light">Every {{ $slot->weekdayLabel() }} also deletes the dates you changed on their own.</p>
                    @endif
                @else
                    <p>This slot is on {{ $date }} only.</p>
                @endif

                @if ($task === 'edit')
                    <div class="row g-3">
                        <div class="col-sm-6" data-crud-field="task.time">
                            <label class="form-label" for="slot-edit-time">Start time <span class="text-danger">*</span></label>
                            <input id="slot-edit-time" type="time" class="form-control @error('task.time') is-invalid @enderror" wire:model="editTime">
                            @error('task.time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6" data-crud-field="task.tables">
                            <label class="form-label" for="slot-edit-tables">Tables <span class="text-danger">*</span></label>
                            <input id="slot-edit-tables" type="number" min="1" max="{{ max(1, $activeTables) }}" step="1" inputmode="numeric" class="form-control @error('task.tables') is-invalid @enderror" wire:model="editTables">
                            <div class="form-text">Up to {{ $activeTables }}, your active tables.</div>
                            @error('task.tables')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12" data-crud-field="task.options">
                            <span class="form-label d-block" id="slot-edit-options-label">Customers can book <span class="text-danger">*</span></span>
                            @include('seller-tablebooking::setup.options', ['model' => 'editOptions', 'prefix' => 'slot-edit-option', 'invalid' => $errors->has('task.options')])
                            @error('task.options')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>
                @endif

                <div data-crud-field="task.slot">
                    @error('task.slot')<div class="alert alert-light-danger mt-3 mb-0" role="alert">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" wire:click="closeTask">Cancel</button>
                <button type="submit" class="btn btn-{{ $task === 'delete' ? 'danger' : 'primary' }}" wire:loading.attr="disabled">{{ $task === 'edit' ? 'Save' : $verb }}</button>
            </div>
        </form>
    </div>
</div>
