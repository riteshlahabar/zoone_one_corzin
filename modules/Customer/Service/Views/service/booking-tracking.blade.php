{{--
    `/bookings/{id}/tracking` — content is the <main> of
    `zoone_one_service_booking_tracking.html`, scoped to #bookingTracking. The
    activity list is the booking's own event log, newest last.
--}}
@php
    $stage = $booking->status->stage();
    $stopped = $stage === 0;
    $start = $booking->starts_at->setTimezone(\App\Support\IstDate::TIMEZONE);
    $steps = ['Request placed', 'Provider confirms', 'Service started', 'Completed'];
@endphp
<main id="bookingTracking" class="wrap" x-data="{ copied: false }">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.bookings') }}" wire:navigate>My Bookings</a> &nbsp; / &nbsp; <b>Track booking</b>
    </div>

    <section class="hero">
        <div>
            <div class="eyebrow">MY BOOKINGS &middot; STATUS &amp; UPDATES</div>
            <h1>Track your service booking</h1>
            <p>Follow your booking from request to completion. Every update from you and the provider is listed below.</p>
        </div>
        <div class="refbox">
            <small>BOOKING REFERENCE</small><strong>{{ $booking->reference }}</strong>
            <button type="button" class="copy" x-on:click="navigator.clipboard.writeText(@js($booking->reference)); copied = true" x-text="copied ? 'COPIED' : 'COPY REFERENCE'">COPY REFERENCE</button>
        </div>
    </section>

    <div class="toolbar" wire:poll.60s>
        <span class="status tone-{{ $booking->status->tone() }}">{{ mb_strtoupper($booking->statusLabel()) }}</span>
        <a class="btn primary" href="{{ route('customer.booking', ['id' => $booking->id]) }}" wire:navigate>View full booking details &rarr;</a>
    </div>

    <div class="layout">
        <section>
            <div class="panel">
                <div class="panel-head"><div><h2>Booking progress</h2><p class="sub">Your service request, from placement to completion</p></div></div>
                <div class="livebar">@unless ($booking->status->isTerminal())<span class="pulse"></span>@endunless
                    <div><strong>{{ $booking->statusLabel() }}</strong><small>{{ $booking->status->hint() }}{{ $booking->status_reason ? ' '.$booking->statusReasonLabel().': '.$booking->status_reason : '' }}</small></div></div>
                <div class="progress">
                    @foreach ($steps as $i => $title)
                        @php($done = ! $stopped && $i + 1 <= $stage)
                        <div class="step {{ $done ? 'done' : 'wait' }}"><div class="circle">{!! $done ? '&check;' : $i + 1 !!}</div>
                            <strong>{{ $title }}</strong><small>{{ $done ? 'Done' : ($stopped ? '—' : 'Upcoming') }}</small></div>
                    @endforeach
                </div>
                <div class="updates">
                    <h2 style="margin-bottom:7px">Booking activity</h2>
                    @foreach ($booking->events->sortBy('id') as $event)
                        @php($by = $event->doneByFor(\App\Enums\BookingActor::Customer))
                        <div class="event"><div class="event-icon">&check;</div>
                            <div><strong>{{ $event->kind->title() }}</strong><p>{{ match ($by) { null => 'Automatic', 'provider' => 'By the provider', default => 'By '.$by } }}{{ $event->note ? ' · '.$event->note : '' }}</p></div>
                            <time>{{ \App\Support\IstDate::dateTime($event->created_at) }}</time></div>
                    @endforeach
                    @if (! $booking->status->isTerminal())
                        <div class="event pending"><div class="event-icon">&#9711;</div>
                            <div><strong>Service visit</strong><p>Planned for your chosen date and time.</p></div>
                            <time>{{ \App\Support\IstDate::date($start) }} &middot; {{ \App\Support\IstDate::time($start) }}</time></div>
                    @endif
                </div>
            </div>
            <div class="panel">
                <div class="panel-head"><div><h2>Appointment details</h2><p class="sub">Your service and appointment window</p></div></div>
                <div class="cardrow"><img src="{{ \App\Support\ItemPhotoUrl::small($booking->service?->image_path) ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $booking->service_name }}">
                    <div><strong>{{ $booking->service_name }}</strong><small>{{ $booking->package_name }} &middot; {{ $booking->location->shortLabel() }}<br>{{ $booking->seller?->store_name }}</small></div></div>
                <div class="info"><span class="ico">&#9638;</span><div><strong>DATE &amp; TIME</strong>
                    <small>{{ $start->format('l') }}, {{ \App\Support\IstDate::date($start) }}<br>{{ \App\Support\IstDate::time($start) }} &ndash; {{ \App\Support\IstDate::time($booking->ends_at) }} (at most)</small></div></div>
                <div class="info"><span class="ico">&#8982;</span><div><strong>{{ $booking->location === \App\Enums\ServiceLocation::AtCustomer ? 'SERVICE ADDRESS' : 'PROVIDER ADDRESS' }}</strong>
                    <small>{{ $booking->location === \App\Enums\ServiceLocation::AtCustomer ? $booking->address_text : \App\Support\StoreAddress::line($booking->seller) }}</small>
                    @if ($booking->location === \App\Enums\ServiceLocation::AtProvider && $booking->seller)
                        <x-shop.directions class="info-directions" :url="$booking->seller->directionsUrl()" :name="$booking->seller->store_name" />
                    @endif
                </div></div>
            </div>
        </section>
        <aside>
            <div class="panel">
                <h2 style="margin-bottom:15px">Booking summary</h2>
                <div class="price"><span>{{ $booking->package_name }}</span><b>{{ $booking->price_label }}</b></div>
                @unless ($booking->visitFee()->isZero()) <div class="price"><span>Visit fee</span><b>{{ $booking->visitFee()->format() }}</b></div> @endunless
                <div class="rule"></div>
                <div class="total"><span>Total</span><strong>{{ $booking->total_label }}</strong></div>
                <div class="price" style="margin-top:13px"><span>Payment method</span><b>{{ $booking->paymentMethodLabel() }}</b></div>
            </div>
            @if ($canCancel || $canReschedule || $cancelNotice || $rescheduleNotice)
                <div class="panel">
                    <h2 style="margin-bottom:7px">Need to make a change?</h2>
                    <p class="sub">Cancel free, or ask the provider for another time.</p>
                    @if ($canReschedule) <a class="btn secondary wide" href="{{ route('customer.booking.manage', ['id' => $booking->id]) }}?do=reschedule" wire:navigate>Request reschedule</a> @endif
                    @if ($canCancel) <a class="btn secondary wide" href="{{ route('customer.booking.manage', ['id' => $booking->id]) }}?do=cancel" wire:navigate>Cancel booking</a> @endif
                    @include('customer::service.booking-change-notices')
                </div>
            @endif
            @if (Route::has('customer.account.help'))
                <div class="panel"><h2 style="margin-bottom:8px">Need assistance?</h2>
                    <p class="sub">Our support team can help with your appointment.</p>
                    <p style="font-size:10px;margin:13px 0 0;font-weight:900"><a href="{{ route('customer.account.help') }}" wire:navigate style="color:var(--purple)">Help Centre &#8599;</a></p></div>
            @endif
        </aside>
    </div>
</main>

@push('styles')
    <style>
        #bookingTracking a.btn.wide{display:block;text-align:center;margin-top:8px}
        @include('customer::service.booking-shared-css', ['scope' => 'bookingTracking'])
        @include('customer::service.css.booking-tracking')
    </style>
@endpush
