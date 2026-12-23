{{-- `/table-bookings/{id}`. Expects: $booking, $canCancel, $canChange, $tooLate, $availability, $minDate, $maxDate --}}
@php
    use App\Enums\TableBookingStatus;
    use App\Support\IstDate;
@endphp
<main id="tableBooking" class="wrap" @if (in_array($booking->current_status, [TableBookingStatus::PendingPayment, TableBookingStatus::Requested], true)) wire:poll.15s @endif>
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.bookings') }}" wire:navigate>My Bookings</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $booking->reference }}</b>
    </div>
    @if ($done)<p class="done" role="status">{{ $done }}</p>@endif
    @if ($problem && in_array($booking->status, [TableBookingStatus::PendingPayment, TableBookingStatus::Cancelled], true))<p class="done bad" role="alert">{{ $problem }}</p>@endif
    <h1>Table at {{ $booking->seller->store_name }}</h1>
    <span class="status tone-{{ $booking->current_status->tone() }}">{{ $booking->cancelled_by === \App\Enums\BookingActor::Customer ? 'Cancelled by you' : $booking->statusLabel() }}</span>
    <p class="lead">{{ $booking->current_status->hint() }}</p>

    <div class="columns">
        <div>
            <section class="panel">
                <h2>Your booking</h2>
                <dl class="facts">
                    <div><dt>Date</dt><dd>{{ $booking->starts_at->format('l') }}, {{ IstDate::date($booking->starts_at) }}</dd></div>
                    <div><dt>Time</dt><dd>{{ IstDate::time($booking->starts_at) }} – {{ IstDate::time($booking->ends_at) }}</dd></div>
                    <div><dt>Guests</dt><dd>{{ $booking->guests }}</dd></div>
                    <div><dt>Table</dt><dd>{{ $booking->table_label }}</dd></div>
                    <div><dt>Name</dt><dd>{{ $booking->contact_name }}</dd></div>
                    <div><dt>Mobile number</dt><dd>{{ $booking->contact_phone }}</dd></div>
                    @if ($booking->note)<div><dt>Note</dt><dd>{{ $booking->note }}</dd></div>@endif
                    @if ($booking->status_reason)<div><dt>Reason</dt><dd>{{ $booking->status_reason }}</dd></div>@endif
                    <div><dt>Booking number</dt><dd>{{ $booking->reference }}</dd></div>
                </dl>
                @if ($tooLate)<p class="notice" style="margin-top:14px">{{ $tooLate }}</p>@endif
                @error('cancel')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                @if (! $changing && ($canChange || $canCancel))
                    <div class="actions">
                        @if ($canChange)<button type="button" class="btn primary" wire:click="startChanging">Change time</button>@endif
                        @if ($canCancel)<button type="button" class="btn stop" wire:click="cancel" wire:confirm="Cancel this table booking?" wire:loading.attr="disabled">Cancel booking</button>@endif
                    </div>
                @endif
                @if ($booking->status === TableBookingStatus::Completed)
                    <div class="actions">@include('customer::engagement.rate-button', ['checklist' => \App\Support\Review\ReviewChecklist::of($booking), 'class' => 'btn primary', 'rateLabel' => 'Rate your visit'])</div>
                @endif
            </section>

            @include('customer::table-booking.paid')

            @if ($changing && $canChange)
                <form class="panel" wire:submit="changeTime" novalidate>
                    <h2>Choose a new time</h2>
                    @include('customer::table-booking.time-picker', ['phone' => $booking->seller->phone])
                    <p class="notice">Your current time is given up, and the restaurant has to accept the new one.</p>
                    <div class="actions">
                        <button type="submit" class="btn primary" wire:loading.attr="disabled" wire:target="changeTime">Save new time</button>
                        <button type="button" class="btn light" wire:click="stopChanging">Keep current time</button>
                    </div>
                </form>
            @endif
        </div>

        <aside class="panel">
            <h2>{{ $booking->seller->store_name }}</h2>
            <dl class="facts">
                <div><dt>Address</dt><dd>{{ $booking->seller->address_line }}, {{ $booking->seller->city }}, {{ $booking->seller->state }} {{ $booking->seller->pincode }}</dd></div>
                @if (filled($booking->seller->phone))<div><dt>Phone</dt><dd><a href="tel:{{ $booking->seller->phone }}">{{ $booking->seller->phone }}</a></dd></div>@endif
            </dl>
        </aside>
    </div>
</main>

@push('styles')
    <style>@include('customer::table-booking.css')</style>
@endpush
