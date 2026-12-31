{{-- One lodging booking for the lodge. Expects: $booking (rooms.room, roomType, payments), $bill (LodgingBill),
     $statusLabel, $canAccept, $canReject, $roomViewDate (Y-m-d or null) --}}
@php
    use App\Support\IstDate;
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
                    <span class="badge badge-light-{{ $booking->current_status->colour() }} f-14" data-lodging-booking-status>{{ $statusLabel }}</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordernone mb-0">
                            <tbody>
                                <tr><th scope="row" class="f-light">Check-in</th><td>{{ $booking->arrives_at->format('l') }}, {{ IstDate::dateTime($booking->arrives_at) }}</td></tr>
                                <tr><th scope="row" class="f-light">Check-out</th><td>{{ $booking->leaves_at->format('l') }}, {{ IstDate::dateTime($booking->leaves_at) }}</td></tr>
                                <tr><th scope="row" class="f-light">Nights</th><td>{{ $booking->nights }}</td></tr>
                                <tr><th scope="row" class="f-light">Guests</th><td>{{ $booking->guests }}</td></tr>
                                <tr>
                                    <th scope="row" class="f-light">{{ Str::plural('Room', $booking->rooms->count()) }}</th>
                                    <td class="text-break" data-lodging-rooms>
                                        {{ $booking->room_titles }}<div class="f-light f-12">{{ $booking->room_type_name }}</div>
                                        @include('seller-lodging::booking.room-photos')
                                        @if ($roomViewDate !== null)
                                            <a href="{{ route('seller.lodging.view', ['date' => $roomViewDate]) }}" wire:navigate>See it in Room view</a>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row" class="f-light">Payment</th>
                                    <td data-lodging-payment>{{ $bill->total()->format() }}, {{ $bill->standing() }}<div class="f-light f-12">{{ $bill->breakdown() }}{{ $bill->discount()->isZero() ? '' : ' = '.$bill->roomsTotal()->format() }}</div>
                                        @unless ($bill->discount()->isZero())
                                            <div class="f-light f-12" data-lodging-coupon>Your coupon {{ $booking->coupon_code }} &minus; {{ $bill->discount()->format() }}</div>
                                        @endunless
                                    </td>
                                </tr>
                                <tr><th scope="row" class="f-light">Name</th><td class="text-break">{{ $booking->contact_name }}</td></tr>
                                <tr><th scope="row" class="f-light">Phone</th><td><a href="tel:{{ $booking->contact_phone }}">{{ $booking->contact_phone }}</a></td></tr>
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
                    <p class="f-light mb-0">{{ $canAccept || $canReject ? 'The customer sees every change.' : 'Nothing left to do on this booking.' }}</p>
                </div>
                @if ($canReject && $rejecting)
                    <form class="card-body" wire:submit="reject" novalidate>
                        <p class="f-light mb-2" data-lodging-refund-note>{{ $bill->beforeRejecting() ?? 'The customer gets a full refund.' }}</p>
                        <div data-crud-field="reason">
                            <label class="form-label" for="reason">Reason <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">required</span></label>
                            <textarea id="reason" rows="3" maxlength="500" class="form-control @error('reason') is-invalid @enderror" wire:model="reason" placeholder="The customer reads this."
                                @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror></textarea>
                            @error('reason')<div class="invalid-feedback d-block" id="reason-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <button type="submit" class="btn btn-danger" wire:loading.attr="disabled">Reject booking</button>
                            <button type="button" class="btn btn-light" wire:click="stopAsking">Go back</button>
                        </div>
                    </form>
                @elseif ($canAccept || $canReject)
                    <div class="card-body d-grid gap-2">
                        @if ($canAccept)
                            <button type="button" class="btn btn-primary" wire:click="accept" wire:loading.attr="disabled">Accept booking</button>
                        @endif
                        @if ($canReject)
                            <button type="button" class="btn btn-outline-danger" wire:click="askReason" wire:loading.attr="disabled">Reject</button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
