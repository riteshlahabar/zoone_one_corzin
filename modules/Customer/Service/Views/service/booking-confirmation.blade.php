{{--
    `/bookings/{id}/confirmation` — content is the <main> of
    `zoone_one_service_booking_confirmation.html`, scoped to #bookingConfirmation.
--}}
<main id="bookingConfirmation" class="wrap" x-data="{ copied: false }">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.bookings') }}" wire:navigate>My Bookings</a> &nbsp; / &nbsp; <b>Booking placed</b>
    </div>

    <section class="success">
        <div class="successcopy">
            <div class="checkmark">&check;</div>
            <div class="eyebrow">BOOKING SENT</div>
            <h1>Your service is booked!</h1>
            <p>{{ $booking->seller?->store_name }} has your request. You'll see their answer in My Bookings{{ $booking->payment_method === \App\Models\Booking::PAY_ONLINE ? '. You have paid online.' : ', and you pay them after the service.' }}</p>
        </div>
        <div class="booking-id">
            <small>YOUR BOOKING REFERENCE</small>
            <strong>{{ $booking->reference }}</strong>
            <button type="button" class="copy" x-on:click="navigator.clipboard.writeText(@js($booking->reference)); copied = true" x-text="copied ? 'COPIED' : 'COPY REFERENCE'">COPY REFERENCE</button>
        </div>
    </section>

    <div class="actions">
        <a class="btn primary" href="{{ route('customer.booking', ['id' => $booking->id]) }}" wire:navigate>View booking details &rarr;</a>
        <a class="btn secondary" href="{{ route('customer.booking.tracking', ['id' => $booking->id]) }}" wire:navigate>Track booking</a>
        <a class="btn secondary" href="{{ route('customer.home') }}" wire:navigate>Go to home</a>
    </div>

    <div class="layout">
        <section>
            <div class="panel">
                <div class="panel-head"><div><h2>What happens next?</h2><p class="sub">{{ $booking->status->hint() }}</p></div>
                    <span class="status tone-{{ $booking->status->tone() }}">{{ mb_strtoupper($booking->statusLabel()) }}</span></div>
                @include('customer::service.booking-timeline')
            </div>
            <div class="panel">
                <div class="panel-head"><div><h2>Appointment details</h2><p class="sub">Your service information</p></div>
                    <span class="status">{{ mb_strtoupper($booking->starts_at->setTimezone(\App\Support\IstDate::TIMEZONE)->format('d M Y')) }}</span></div>
                @include('customer::service.booking-info')
            </div>
            <div class="panel">
                <div class="panel-head"><div><h2>Your service professional</h2><p class="sub">Provider for this appointment</p></div><span class="status">VERIFIED</span></div>
                @include('customer::service.booking-provider')
            </div>
        </section>
        <aside>
            @include('customer::service.booking-price')
            <div class="panel">
                <h2 style="margin-bottom:13px">A few helpful reminders</h2>
                <p class="support">&bull; Keep your phone available for provider updates.<br>&bull; Make sure the provider can reach the service address.<br>&bull; You can cancel free, or ask to reschedule, from your booking details until the job starts.</p>
            </div>
            @if (Route::has('customer.account.help'))
                <div class="panel"><h2 style="margin-bottom:8px">Need assistance?</h2>
                    <p class="support">Our support team can help. <a href="{{ route('customer.account.help') }}" wire:navigate>Visit Help Centre &#8599;</a></p></div>
            @endif
        </aside>
    </div>
</main>

@push('styles')
    <style>
        @include('customer::service.booking-shared-css', ['scope' => 'bookingConfirmation'])
        @include('customer::service.css.booking-confirmation')
    </style>
@endpush
