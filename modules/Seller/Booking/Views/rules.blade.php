@php($label = static fn (int $h): string => \App\Booking\BookingRules::cutoffLabel($h))
<div class="container-fluid">
    @include('cuba.layouts.flash')
    <div class="row">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-1">Booking rules</h5>
                    <p class="f-light mb-0">How late customers may cancel or reschedule, and whether you may cancel a confirmed booking. Customers see these before they book.</p>
                </div>
                <form class="card-body" wire:submit="save" novalidate>
                    <div class="mb-3" data-crud-field="cancelCutoffHours">
                        <label class="form-label" for="cancelCutoffHours">Cancellation cutoff <span class="text-danger">*</span></label>
                        <select id="cancelCutoffHours" class="form-select @error('cancelCutoffHours') is-invalid @enderror" wire:model="cancelCutoffHours">
                            @foreach ($cutoffs as $h)<option value="{{ $h }}">{{ $label($h) }}</option>@endforeach
                        </select>
                        <div class="form-text">Customers cannot cancel within this many hours of the start time.</div>
                        @error('cancelCutoffHours')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3" data-crud-field="rescheduleCutoffHours">
                        <label class="form-label" for="rescheduleCutoffHours">Reschedule cutoff <span class="text-danger">*</span></label>
                        <select id="rescheduleCutoffHours" class="form-select @error('rescheduleCutoffHours') is-invalid @enderror" wire:model="rescheduleCutoffHours">
                            @foreach ($cutoffs as $h)<option value="{{ $h }}">{{ $label($h) }}</option>@endforeach
                        </select>
                        <div class="form-text">Customers cannot ask for a new time within this many hours of the start time.</div>
                        @error('rescheduleCutoffHours')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3" data-crud-field="maxReschedules">
                        <label class="form-label" for="maxReschedules">Reschedules per booking <span class="text-danger">*</span></label>
                        <select id="maxReschedules" class="form-select @error('maxReschedules') is-invalid @enderror" wire:model="maxReschedules">
                            @foreach (range(0, $maxLimit) as $n)<option value="{{ $n }}">{{ $n === 0 ? '0 — rescheduling off' : $n }}</option>@endforeach
                        </select>
                        <div class="form-text">Approved and pending requests both count.</div>
                        @error('maxReschedules')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3" data-crud-field="providerCanCancel">
                        <div class="form-check form-switch">
                            <input class="form-check-input @error('providerCanCancel') is-invalid @enderror" type="checkbox" role="switch" id="providerCanCancel" wire:model="providerCanCancel">
                            <label class="form-check-label" for="providerCanCancel">I may cancel a confirmed booking (with a reason the customer sees)</label>
                        </div>
                        @error('providerCanCancel')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Save rules</button>
                </form>
            </div>
        </div>
    </div>
</div>
