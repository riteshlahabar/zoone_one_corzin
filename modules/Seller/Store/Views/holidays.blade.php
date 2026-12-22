{{-- Dates the store is shut all day. Upcoming only: past dates drop off. --}}
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-1">Holidays</h5>
        <p class="f-light mb-0">
            On these dates (IST) your store shows as closed and takes no {{ $orders }}, whatever the weekly hours say.
        </p>
    </div>

    <div class="card-body">
        @if ($flash)
            <div class="alert alert-light-success py-2">{{ $flash }}</div>
        @endif

        <div class="row g-3 align-items-end mb-3">
            <div class="col-md-4" data-crud-field="holiday-date">
                <label class="form-label" for="holiday-date">
                    Closed on <span class="text-danger" aria-hidden="true">*</span>
                    <span class="visually-hidden">required</span>
                </label>
                <input id="holiday-date" type="date" min="{{ \App\Support\IstDate::today()->format('Y-m-d') }}"
                    class="form-control @error('closedOn') is-invalid @enderror" wire:model="closedOn">
                @error('closedOn')
                    <div class="invalid-feedback d-block" data-crud-error>{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-5" data-crud-field="holiday-note">
                <label class="form-label" for="holiday-note">Note</label>
                <input id="holiday-note" type="text" maxlength="100" placeholder="e.g. Diwali"
                    class="form-control @error('note') is-invalid @enderror" wire:model="note">
                @error('note')
                    <div class="invalid-feedback d-block" data-crud-error>{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-primary w-100" wire:click="add" wire:loading.attr="disabled">
                    <i class="fa-solid fa-plus me-1"></i> Add holiday
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Note</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($holidays as $holiday)
                        <tr wire:key="holiday-{{ $holiday->id }}">
                            <td>{{ \App\Support\IstDate::date($holiday->closed_on) }}</td>
                            <td>{{ $holiday->closed_on->format('l') }}</td>
                            <td>{{ $holiday->note ?? '—' }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    wire:click="remove({{ $holiday->id }})"
                                    wire:confirm="Remove this holiday?">Remove</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center f-light">No upcoming holidays.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
