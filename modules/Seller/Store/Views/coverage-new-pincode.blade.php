{{-- Sales coverage: city and state of a pincode the list does not hold yet.
     Expects: $newPincode (string), $allStates (value => label) --}}
<div class="border rounded p-3 mt-2" wire:key="new-pincode-{{ $newPincode }}">
    <p class="mb-2"><strong>{{ $newPincode }}</strong> is new to ZooneOne. Enter its city and state to add it.</p>
    <div class="row g-2">
        <div class="col-sm-6" data-crud-field="newCity">
            <label class="form-label" for="new-pincode-city">City / district <span class="text-danger">*</span></label>
            <input id="new-pincode-city" type="text" maxlength="80" wire:model="newCity" wire:keydown.enter.prevent="addNewPincode"
                class="form-control @error('newCity') is-invalid @enderror">
            @error('newCity') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>
        <div class="col-sm-6" data-crud-field="newState">
            <label class="form-label" for="new-pincode-state">State <span class="text-danger">*</span></label>
            <select id="new-pincode-state" wire:model="newState" class="form-select @error('newState') is-invalid @enderror">
                <option value="">Select state / union territory</option>
                @foreach ($allStates as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('newState') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>
    </div>
    <button type="button" class="btn btn-outline-primary btn-sm mt-2" wire:click="addNewPincode">Add pincode {{ $newPincode }}</button>
</div>
