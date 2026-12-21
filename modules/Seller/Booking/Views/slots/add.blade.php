{{-- One more slot on the shown date. --}}
<form class="border rounded p-3 mb-3" wire:submit="addSlot" novalidate>
    <div class="row g-3">
        <div class="col-sm-4" data-crud-field="newSlot.time">
            <label class="form-label" for="slot-new-time">Start time <span class="text-danger">*</span></label>
            <input id="slot-new-time" type="time" class="form-control @error('newSlot.time') is-invalid @enderror" wire:model="newSlot.time" @error('newSlot.time') aria-invalid="true" aria-describedby="slot-new-time-error" @enderror>
            @error('newSlot.time')<div id="slot-new-time-error" class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-4" data-crud-field="newSlot.minutes">
            <label class="form-label" for="slot-new-minutes">Slot length <span class="text-danger">*</span></label>
            <select id="slot-new-minutes" class="form-select @error('newSlot.minutes') is-invalid @enderror" wire:model="newSlot.minutes">
                @foreach (\App\Actions\Booking\Data\SlotPlan::INTERVALS as $minutes => $label)
                    <option value="{{ $minutes }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('newSlot.minutes')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-4" data-crud-field="newSlot.capacity">
            <label class="form-label" for="slot-new-capacity">Capacity <span class="text-danger">*</span></label>
            <input id="slot-new-capacity" type="number" min="1" max="{{ \App\Actions\Booking\Data\SlotPlan::MAX_CAPACITY }}" step="1" class="form-control @error('newSlot.capacity') is-invalid @enderror" wire:model="newSlot.capacity">
            @error('newSlot.capacity')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <button type="button" class="btn btn-light btn-sm" wire:click="stopAdding">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled" wire:target="addSlot">Add slot</button>
    </div>
</form>
