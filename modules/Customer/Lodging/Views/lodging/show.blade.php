{{-- `/lodging-bookings/{id}`. Expects: $booking, $bill (LodgingBill), $cancelNotice (null once it cannot be cancelled), $tooLate --}}
@php
    use App\Enums\BookingActor;
    use App\Enums\LodgingBookingStatus as Status;
    use App\Support\IstDate;
    use Illuminate\Support\Str;
    $status = $booking->current_status;
    $roomCount = $booking->rooms->count();
@endphp
<main id="lodge" class="wrap" @if (in_array($status, [Status::PendingPayment, Status::Requested], true)) wire:poll.15s @endif>
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.bookings') }}" wire:navigate>My Bookings</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $booking->reference }}</b>
    </div>

    @if (! in_array($status, [Status::Cancelled, Status::Expired], true))
        @include('customer::lodging.steps', [
            'at' => match ($status) { Status::PendingPayment => 2, Status::Confirmed => 4, default => 3 },
            'last' => match ($status) { Status::Confirmed => 'Lodge accepted', Status::Rejected => 'Not accepted', default => 'Lodge accepts' },
            'refused' => $status === Status::Rejected,
        ])
    @endif

    @if ($done)<p class="done" role="status">{{ $done }}</p>@endif
    @if ($problem && in_array($status, [Status::PendingPayment, Status::Cancelled], true))<p class="done bad" role="alert">{{ $problem }}</p>@endif

    <h1>Stay at {{ $booking->seller->store_name }}</h1>
    <span class="status tone-{{ $status->tone() }}">{{ $booking->cancelled_by === BookingActor::Customer ? 'Cancelled by you' : $booking->statusLabel() }}</span>
    <p class="lead">{{ $status->hintFor($roomCount) }}</p>

    <div class="columns">
        <div>
            <section class="panel">
                <h2>Your booking</h2>
                @include('customer::lodging.given-rooms', ['given' => $booking->rooms->map(fn ($room): array => [$room->title(), $booking->photosOf($room)])])
                <dl class="facts">
                    <div><dt>Room type</dt><dd>{{ $booking->room_type_name }}</dd></div>
                    <div><dt>Rooms booked</dt><dd>{{ $roomCount }} ({{ $booking->room_titles }})</dd></div>
                    <div><dt>Check-in</dt><dd>{{ $booking->check_in->format('l') }}, <span class="when">{{ IstDate::dateTime($booking->arrives_at) }}</span></dd></div>
                    <div><dt>Check-out</dt><dd>{{ $booking->check_out->format('l') }}, <span class="when">{{ IstDate::dateTime($booking->leaves_at) }}</span></dd></div>
                    <div><dt>Nights</dt><dd>{{ $booking->nights }}</dd></div>
                    <div><dt>Guests</dt><dd>{{ $booking->guests }}</dd></div>
                    <div><dt>Name</dt><dd>{{ $booking->contact_name }}</dd></div>
                    <div><dt>Mobile number</dt><dd>{{ $booking->contact_phone }}</dd></div>
                    @if ($booking->status_reason)<div><dt>Reason</dt><dd>{{ $booking->status_reason }}</dd></div>@endif
                    <div><dt>Booking number</dt><dd>{{ $booking->reference }}</dd></div>
                </dl>
                <div data-field="cancel">
                    @error('cancel')<p class="done bad" role="alert">{{ $message }}</p>@enderror
                </div>
                @if ($cancelNotice)
                    <p class="notice">{{ $cancelNotice }}@if ($bill->isPaid())@if ($status === Status::Requested)<br>@endif If you cancel, the full {{ $bill->total()->format() }} is refunded.@endif</p>
                    <div class="actions">
                        <button type="button" class="btn stop" wire:click="cancel" wire:loading.attr="disabled"
                            wire:confirm="Cancel this booking?{{ $bill->isPaid() ? ' '.$bill->total()->format().' is refunded to you in full.' : '' }}">Cancel booking</button>
                    </div>
                @elseif ($tooLate)
                    <p class="notice">{{ $tooLate }}</p>
                @endif
            </section>

            <section class="panel" data-lodging-payment>
                <h2>Payment</h2>
                <ul class="bill">
                    <li><span>{{ $bill->breakdown() }}</span><span>{{ $bill->roomsTotal()->format() }}</span></li>
                    @unless ($bill->discount()->isZero())
                        <li><span>Coupon {{ $booking->coupon_code }}</span><span>&minus; {{ $bill->discount()->format() }}</span></li>
                    @endunless
                </ul>
                <div class="total"><span>Total</span><strong>{{ $bill->total()->format() }}</strong></div>
                @if ($status === Status::PendingPayment)
                    <div class="actions"><livewire:customer.payment.pay-now :reference="$booking->reference" :key="'pay-'.$booking->id" /></div>
                @else
                    <p class="small first">{{ $bill->forCustomer() }}</p>
                @endif
            </section>
        </div>

        <aside class="panel">
            <h2>{{ $booking->seller->store_name }}</h2>
            <dl class="facts">
                <div><dt>Address</dt><dd>{{ \App\Support\StoreAddress::line($booking->seller) }}</dd></div>
                @if (filled($booking->seller->phone))<div><dt>Phone</dt><dd><a href="tel:{{ $booking->seller->phone }}">{{ $booking->seller->phone }}</a></dd></div>@endif
            </dl>
        </aside>
    </div>
</main>

@push('styles')
    <style>@include('customer::lodging.css')</style>
@endpush
