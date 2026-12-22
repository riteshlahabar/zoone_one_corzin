{{-- One table booking for the restaurant. Expects: $booking, $moves (status + why it is held back) --}}
@php
    use App\Enums\TableBookingStatus;
    use App\Support\IstDate;
    $labels = [
        TableBookingStatus::Confirmed->value => 'Accept booking',
        TableBookingStatus::Rejected->value => 'Reject',
        TableBookingStatus::Arrived->value => 'Guests arrived',
        TableBookingStatus::Completed->value => 'Mark completed',
        TableBookingStatus::NoShow->value => 'No-show',
        TableBookingStatus::Cancelled->value => 'Cancel booking',
    ];
    $stops = [TableBookingStatus::Rejected, TableBookingStatus::NoShow, TableBookingStatus::Cancelled];
@endphp
<div class="container-fluid">
    @include('cuba.layouts.flash')
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">{{ $booking->reference }}</h4>
                        <p class="f-light mb-0">Booked {{ IstDate::dateTime($booking->created_at) }}</p>
                    </div>
                    <span class="badge badge-light-{{ $booking->current_status->colour() }} f-14" data-table-booking-status>{{ $booking->statusLabel() }}</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordernone mb-0">
                            <tbody>
                                <tr><th scope="row" class="f-light">When</th><td>{{ $booking->starts_at->format('l') }}, {{ IstDate::dateTime($booking->starts_at) }}<div class="f-light f-12">Table held until {{ IstDate::time($booking->ends_at) }}</div></td></tr>
                                <tr><th scope="row" class="f-light">Guests</th><td>{{ $booking->guests }}</td></tr>
                                <tr><th scope="row" class="f-light">Table</th><td>{{ $booking->table_label }}</td></tr>
                                @include('seller-tablebooking::payment')
                                <tr><th scope="row" class="f-light">Name</th><td class="text-break">{{ $booking->contact_name }}</td></tr>
                                <tr><th scope="row" class="f-light">Phone</th><td><a href="tel:{{ $booking->contact_phone }}">{{ $booking->contact_phone }}</a></td></tr>
                                @if ($booking->note)<tr><th scope="row" class="f-light">Note</th><td class="text-break" style="white-space:pre-line">{{ $booking->note }}</td></tr>@endif
                                @if ($booking->status_reason)<tr><th scope="row" class="f-light">Reason</th><td class="text-break">{{ $booking->status_reason }}</td></tr>@endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Next step</h5>
                    <p class="f-light mb-0">{{ $moves === [] ? 'Nothing left to do on this booking.' : 'The customer sees every change.' }}</p>
                </div>
                @if ($moves !== [])
                    <div class="card-body">
                        @if ($asking !== '')
                            <form wire:submit="move('{{ $asking }}')" novalidate>
                                @if ($refundNote = \App\TableBooking\TableBookingBill::of($booking)->beforeStopping())<p class="f-light mb-2" data-table-refund-note>{{ $refundNote }}</p>@endif
                                <div data-crud-field="reason">
                                    <label class="form-label" for="reason">Reason <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea id="reason" rows="3" maxlength="500" class="form-control @error('reason') is-invalid @enderror" wire:model="reason" placeholder="The customer reads this."></textarea>
                                    @error('reason')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <button type="submit" class="btn btn-danger" wire:loading.attr="disabled">{{ $asking === TableBookingStatus::Rejected->value ? 'Reject booking' : 'Cancel booking' }}</button>
                                    <button type="button" class="btn btn-light" wire:click="stopAsking">Go back</button>
                                </div>
                            </form>
                        @else
                            <div class="d-grid gap-2">
                                @foreach ($moves as $move)
                                    <button type="button" class="btn btn-{{ in_array($move['status'], $stops, true) ? 'outline-danger' : 'primary' }}"
                                        wire:click="move('{{ $move['status']->value }}')" wire:loading.attr="disabled"
                                        @disabled($move['held'] !== null)>{{ $labels[$move['status']->value] }}</button>
                                    @if ($move['held'] !== null)<p class="f-light f-12 mb-0">{{ $move['held'] }}</p>@endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
