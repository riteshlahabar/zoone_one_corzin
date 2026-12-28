{{--
    `/bookings/{id}/manage` — content is the <main> of
    `zoone_one_booking_cancellation_reschedule.html`, scoped to #manageBooking.
    What it says about money comes from BookingPaymentPosition ($payment).
--}}
@php($start = $booking->starts_at->setTimezone(\App\Support\IstDate::TIMEZONE))
<main id="manageBooking" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.bookings') }}" wire:navigate>My Bookings</a> &nbsp; / &nbsp; <b>Manage booking</b>
    </div>

    <section class="hero">
        <div class="eyebrow">MY BOOKINGS &middot; MANAGE APPOINTMENT</div>
        <h1>Cancellation &amp; rescheduling</h1>
        <p>Ask the provider for a new time, or cancel. Cancelling is free, within the store's booking rules.</p>
    </section>

    <div class="refrow">
        <div class="ref">BOOKING REFERENCE &nbsp; <b>{{ $booking->reference }}</b></div>
        <span class="status tone-{{ $booking->status->tone() }}">{{ mb_strtoupper($booking->statusLabel()) }}</span>
    </div>

    <div class="layout">
        <section class="panel">
            @if ($done)
                <div class="result success" role="status" style="margin:0 0 14px">{{ $done }}</div>
            @endif

            @if (! $canCancel && ! $canReschedule)
                <h2>This booking can no longer be changed</h2>
                <p class="sub">{{ $booking->status->hint() }}</p>
                @include('customer::service.booking-change-notices')
            @else
                <h2>What would you like to do?</h2>
                <p class="sub">Choose an action and fill in the details below.</p>
                @include('customer::service.booking-change-notices')
                <div class="tabs">
                    @if ($canReschedule) <button type="button" class="tab {{ $mode === 'reschedule' ? 'active' : '' }}" wire:click="setMode('reschedule')">&#8635; &nbsp; Reschedule booking</button> @endif
                    @if ($canCancel) <button type="button" class="tab {{ $mode === 'cancel' ? 'active' : '' }}" wire:click="setMode('cancel')">&times; &nbsp; Cancel booking</button> @endif
                </div>

                <form wire:submit="submit" novalidate>
                    @if ($mode === 'reschedule')
                        @if ($booking->hasPendingReschedule())
                            <div class="notice" style="margin-top:0">You already asked for {{ \App\Support\IstDate::dateTime($booking->reschedule_starts_at) }}. A new request replaces it.</div>
                        @endif
                        <div class="two">
                            <div class="formrow" data-field="newDate">
                                <label for="newDate">PREFERRED NEW DATE <span class="req">*</span></label>
                                <input type="date" id="newDate" min="{{ $minDate }}" max="{{ $maxDate }}" wire:model.live="newDate">
                                @error('newDate') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="formrow" data-field="newTime">
                                <label for="newTime">PREFERRED TIME SLOT <span class="req">*</span></label>
                                <select id="newTime" wire:model="newTime">
                                    <option value="">{{ $newDate === '' ? 'Choose a date first' : ($timeSlots === [] ? 'No free slots that day' : 'Select a time') }}</option>
                                    @foreach ($timeSlots as $slot)
                                        <option value="{{ $slot['time'] }}">{{ $slot['label'] }} &middot; {{ $slot['period'] }}</option>
                                    @endforeach
                                </select>
                                @error('newTime') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                        @foreach ($breakNotices as $notice)
                            <div class="notice break-notice" wire:key="break-{{ $loop->index }}">{{ $notice }}</div>
                        @endforeach
                        </div>
                    @endif
                    <div class="formrow" data-field="reason">
                        <label for="reason">{{ $mode === 'cancel' ? 'REASON FOR CANCELLATION' : 'REASON FOR RESCHEDULING' }} <span class="req">*</span></label>
                        <select id="reason" wire:model="reason">
                            <option value="">Select a reason</option>
                            @foreach ($reasons as $option) <option value="{{ $option }}">{{ $option }}</option> @endforeach
                        </select>
                        @error('reason') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="formrow" data-field="notes">
                        <label for="notes">ADDITIONAL NOTES (OPTIONAL)</label>
                        <textarea id="notes" maxlength="500" wire:model="notes" placeholder="Anything the provider should know…"></textarea>
                        @error('notes') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <button class="btn primary full" type="submit" wire:loading.attr="disabled">{{ $mode === 'cancel' ? 'Cancel this booking' : 'Send reschedule request' }}</button>
                </form>
            @endif
        </section>

        <aside>
            <div class="panel">
                <h2>Current booking</h2>
                <p class="sub">Check your appointment before making a change</p>
                <div class="booking"><img src="{{ \App\Support\ItemPhotoUrl::small($booking->service?->image_path) ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $booking->service_name }}">
                    <div><strong>{{ $booking->service_name }}</strong><small>@if ($booking->hasSeveralServices()) @include('customer::service.booking-services') @else {{ $booking->package_name }} &middot; @endif {{ $booking->location->shortLabel() }}<br>{{ $booking->seller?->store_name }}</small></div></div>
                <div class="rule"></div>
                <div class="info"><span class="ico">&#9638;</span><div><strong>CURRENT DATE</strong><small>{{ $start->format('l') }}, {{ \App\Support\IstDate::date($start) }}</small></div></div>
                <div class="info"><span class="ico">&#9711;</span><div><strong>CURRENT TIME</strong><small>{{ \App\Support\IstDate::time($start) }} &ndash; {{ \App\Support\IstDate::time($booking->ends_at) }}</small></div></div>
                <div class="rule"></div>
                <div class="info"><span class="ico">&#8377;</span><div><strong>BOOKING TOTAL</strong><small>{{ $booking->total_label }} &middot; {{ $booking->paymentMethodLabel() }}</small></div></div>
            </div>
            <div class="panel">
                <h2>Before you continue</h2>
                @include('customer::service.booking-rules', ['rules' => $rules])
                @if ($rules->maxReschedules > 0)
                    <div class="policy"><b>Reschedules used:</b> {{ $reschedulesUsed }} of {{ $rules->maxReschedules }}. Your new time is a request; until the provider approves it your current time stays booked.</div>
                @endif
                <div class="policy" data-payment-position>{{ $payment->isStopped() ? $payment->afterCancelling() : $payment->beforeCancelling() }}</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn" style="background:#fff;border:1px solid #ddd9eb;color:var(--purple)" href="{{ route('customer.booking', ['id' => $booking->id]) }}" wire:navigate>Booking details</a>
                <a class="btn" style="background:#fff;border:1px solid #ddd9eb;color:var(--purple)" href="{{ route('customer.booking.tracking', ['id' => $booking->id]) }}" wire:navigate>Track booking</a>
            </div>
        </aside>
    </div>
</main>

@push('styles')
    <style>
        @include('customer::service.booking-shared-css', ['scope' => 'manageBooking'])
        @include('customer::service.css.manage-booking')
    </style>
@endpush
