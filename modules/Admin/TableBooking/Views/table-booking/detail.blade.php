{{-- One table booking for the admin. Expects: $booking, $canCancel --}}
@php
    use App\Support\IstDate;
    $facts = [
        'Restaurant' => $booking->seller->store_name.' · '.$booking->seller->phone,
        'Guest' => $booking->contact_name.' · '.$booking->contact_phone,
        'Account' => $booking->customer->name,
        'Date and time' => IstDate::dateTime($booking->starts_at).' – '.IstDate::time($booking->ends_at),
        'Guests' => (string) $booking->guests,
        'Table' => $booking->table_label,
        'Booked' => IstDate::dateTime($booking->created_at),
        'Note' => $booking->note,
        'Reason' => $booking->status_reason,
    ];
@endphp
<div class="container-fluid">
    @include('cuba.layouts.flash')
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <h5 class="mb-0">{{ $booking->reference }}</h5>
                    <span class="badge badge-light-{{ $booking->current_status->colour() }}" data-table-booking-status>{{ $booking->statusLabel() }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ($facts as $label => $value)
                            @continue(blank($value))
                            <div class="col-md-6"><p class="f-light f-12 mb-1">{{ $label }}</p><p class="mb-0 text-break">{{ $value }}</p></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Cancel booking</h5></div>
                <div class="card-body">
                    @if ($canCancel)
                        <form wire:submit="cancel" novalidate data-crud-field="reason">
                            <label class="form-label" for="reason">Reason <span class="text-danger" aria-hidden="true">*</span></label>
                            <textarea id="reason" rows="3" maxlength="500" class="form-control @error('reason') is-invalid @enderror" wire:model="reason" placeholder="The customer and the restaurant read this."></textarea>
                            @error('reason')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            <button type="submit" class="btn btn-danger mt-3" wire:loading.attr="disabled">Cancel booking</button>
                        </form>
                    @else
                        <p class="mb-0 f-light">This booking can no longer be cancelled.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
