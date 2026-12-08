<div class="container-fluid">
    @include('cuba.layouts.flash')
    <div class="card">
        <div class="card-header pb-0">
            <h5 class="mb-1">Weekly booking slots</h5>
            <p class="f-light mb-0">Customers pick a start time from these. Capacity is how many jobs you can run at the same time; a booking blocks its package's longest duration.</p>
        </div>
        <form class="card-body" wire:submit="save" novalidate>
            <div class="table-responsive">
                <table class="table">
                    <thead class="bg-light">
                        <tr><th scope="col">Day <span class="text-danger">*</span></th><th scope="col">Start time <span class="text-danger">*</span></th><th scope="col">Capacity <span class="text-danger">*</span></th><th scope="col"></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $i => $row)
                            <tr wire:key="slot-{{ $i }}">
                                <td data-crud-field="rows.{{ $i }}.weekday">
                                    <select class="form-select @error('rows.'.$i.'.weekday') is-invalid @enderror" wire:model="rows.{{ $i }}.weekday" aria-label="Day">
                                        @foreach (\Modules\Seller\Booking\Livewire\SlotSchedule::WEEKDAYS as $n => $day)<option value="{{ $n }}">{{ $day }}</option>@endforeach
                                    </select>
                                    @error('rows.'.$i.'.weekday')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </td>
                                <td data-crud-field="rows.{{ $i }}.time">
                                    <input type="time" class="form-control @error('rows.'.$i.'.time') is-invalid @enderror" wire:model="rows.{{ $i }}.time" aria-label="Start time">
                                    @error('rows.'.$i.'.time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </td>
                                <td data-crud-field="rows.{{ $i }}.capacity">
                                    <input type="number" min="1" max="{{ \App\Actions\Booking\SaveProviderSlotsAction::MAX_CAPACITY }}" class="form-control @error('rows.'.$i.'.capacity') is-invalid @enderror" wire:model="rows.{{ $i }}.capacity" aria-label="Capacity">
                                    @error('rows.'.$i.'.capacity')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </td>
                                <td class="text-end"><button type="button" class="btn btn-outline-danger btn-sm" wire:click="removeRow({{ $i }})">Remove</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center f-light">No slots yet. Customers cannot book you until you add some.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex gap-2 flex-wrap mt-3">
                <button type="button" class="btn btn-light" wire:click="addRow">Add slot</button>
                <button type="button" class="btn btn-light" wire:click="copyMondayToAll">Copy Monday to every day</button>
                <button type="submit" class="btn btn-primary ms-auto" wire:loading.attr="disabled">Save slots</button>
            </div>
        </form>
    </div>
</div>
