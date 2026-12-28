{{--
    `/bookings/{id}` — content is the <main> of `zoone_one_service_booking_details.html`,
    scoped to #bookingDetail.
--}}
<main id="bookingDetail" class="wrap" x-data="{ copied: false }">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.bookings') }}" wire:navigate>My Bookings</a> &nbsp; / &nbsp; <b>Booking details</b>
    </div>

    @if (session('error'))
        <div class="flash bad" role="alert">{{ session('error') }}</div>
    @endif

    <section class="hero">
        <div>
            <div class="eyebrow">MY BOOKING &middot; FULL DETAILS</div>
            <h1>Booking details</h1>
            <p>{{ $booking->customerHint() }}</p>
        </div>
        <div class="refbox">
            <small>BOOKING REFERENCE</small>
            <strong>{{ $booking->reference }}</strong>
            <button type="button" class="copy" x-on:click="navigator.clipboard.writeText(@js($booking->reference)); copied = true" x-text="copied ? 'COPIED' : 'COPY REFERENCE'">COPY REFERENCE</button>
        </div>
    </section>

    <div class="toolbar">
        <span class="status tone-{{ $booking->status->tone() }}">{{ mb_strtoupper($booking->statusLabel()) }}</span>
        <div class="crumb-actions">
            @if ($booking->status === \App\Enums\BookingStatus::PendingPayment)
                <livewire:customer.payment.pay-now :reference="$booking->reference" :key="'pay-'.$booking->id" />
            @endif
            <a class="btn secondary" href="{{ route('customer.booking.tracking', ['id' => $booking->id]) }}" wire:navigate>Track booking &rarr;</a>
            @include('customer::service.booking-review-link', ['class' => 'btn secondary'])
            <a class="btn primary" href="{{ route('customer.bookings') }}" wire:navigate>All bookings</a>
        </div>
    </div>

    <div class="layout">
        <section>
            <div class="panel">
                <div class="panel-head"><div><h2>{{ $booking->hasSeveralServices() ? 'Services booked' : 'Service booked' }}</h2><p class="sub">{{ $booking->hasSeveralServices() ? 'Your '.$booking->services->count().' services, done one after another' : 'Your selected service' }}</p></div><span class="tag">{{ mb_strtoupper($booking->location->shortLabel()) }}</span></div>
                <div class="summary-service">
                    <img src="{{ \App\Support\ItemPhotoUrl::small($booking->service?->image_path) ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $booking->service_name }}">
                    <div><h3>{{ $booking->service_name }}</h3>
                        <p>@if ($booking->hasSeveralServices()) @include('customer::service.booking-services') @else {{ $booking->package_name }} &middot; @endif {{ $booking->location->label() }}<br>{{ $booking->hasSeveralServices() ? 'Total time' : 'Estimated duration' }}: {{ $booking->duration()->label() }}</p>
                        <span class="tag">ZOONE VERIFIED PROVIDER</span></div>
                </div>
            </div>
            <div class="panel">
                <div class="panel-head"><div><h2>Appointment &amp; location</h2><p class="sub">Where and when the professional is expected</p></div></div>
                @include('customer::service.booking-info')
                @if ($answer)
                    <div class="notice" role="status">{{ $answer['text'] }}</div>
                @endif
                @if ($booking->status === \App\Enums\BookingStatus::AwaitingCustomer)
                    <div class="notice" data-proposal>
                        <b>The provider proposes:</b>
                        @if ($booking->proposed_starts_at) new time {{ \App\Support\IstDate::dateTime($booking->proposed_starts_at) }}@endif
                        @if ($booking->proposedPrice() && $payment->priceIsFixed()) <br>{{ $payment->priceKept() }} {{ $booking->proposed_starts_at ? '' : 'Accept to keep your booked time.' }}
                        @elseif ($booking->proposedPrice()) {{ $booking->proposed_starts_at ? '·' : '' }} price {{ $booking->proposedPrice()->format() }}@endif
                        @if ($booking->status_reason) <br>“{{ $booking->status_reason }}”@endif
                        <div style="display:flex;gap:8px;margin-top:10px">
                            <button type="button" class="btn primary" wire:click="answerProposal('accept')" wire:loading.attr="disabled">Accept</button>
                            <button type="button" class="btn light" wire:click="answerProposal('decline')"
                                wire:confirm="Decline the proposal? The booking will be cancelled. {{ $payment->beforeCancelling() }}" wire:loading.attr="disabled">Decline</button>
                        </div>
                    </div>
                @endif
                @if ($booking->hasPendingReschedule())
                    <div class="notice"><b>Reschedule requested:</b> {{ \App\Support\IstDate::dateTime($booking->reschedule_starts_at) }} &middot; waiting for the provider. Your current time stays booked until they approve.</div>
                @endif
            </div>
            <div class="panel">
                <div class="panel-head"><div><h2>Assigned service provider</h2><p class="sub">Provider for this appointment</p></div></div>
                @include('customer::service.booking-provider')
            </div>
            <div class="panel">
                <div class="panel-head"><div><h2>Booking status</h2><p class="sub">The steps after your request</p></div></div>
                @include('customer::service.booking-timeline')
                <div class="notice"><b>Current status:</b> {{ $booking->customerHint() }}
                    @if ($booking->status_reason) <br><b>{{ $booking->statusReasonLabel() }}:</b> {{ $booking->status_reason }} @endif</div>
            </div>
        </section>
        <aside>
            @include('customer::service.booking-price')
            <div class="panel">
                <h2 style="margin-bottom:13px">Booking actions</h2>
                <div class="actions-list">
                    <a class="action-row" href="{{ route('customer.booking.tracking', ['id' => $booking->id]) }}" wire:navigate><div><b>Track this booking</b><br><span>View status and updates</span></div><b>&rarr;</b></a>
                    @if ($canReschedule)
                        <a class="action-row" href="{{ route('customer.booking.manage', ['id' => $booking->id]) }}?do=reschedule" wire:navigate><div><b>Request reschedule</b><br><span>Change the date or time</span></div><b>&rarr;</b></a>
                    @endif
                    @if ($canCancel)
                        <a class="action-row" href="{{ route('customer.booking.manage', ['id' => $booking->id]) }}?do=cancel" wire:navigate><div><b>Cancel booking</b><br><span>Free, within the provider's rules</span></div><b>&rarr;</b></a>
                    @endif
                    @include('customer::service.booking-change-notices')
                </div>
            </div>
            <div class="panel">
                <h2 style="margin-bottom:8px">Service policy &amp; support</h2>
                @include('customer::service.booking-rules', ['rules' => $rules])
                <p class="policy">A reschedule needs the provider's approval; until then your current time stays booked.</p>
                @if (Route::has('customer.account.help'))
                    <p class="policy">Need help? <a class="link" href="{{ route('customer.account.help') }}" wire:navigate>Visit Help Centre &#8599;</a></p>
                @endif
            </div>
        </aside>
    </div>
</main>

@push('styles')
    <style>
        @include('customer::service.booking-shared-css', ['scope' => 'bookingDetail'])
        @include('customer::service.css.booking-detail')
    </style>
@endpush
