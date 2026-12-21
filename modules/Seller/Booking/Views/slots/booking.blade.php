{{-- One booking on a slot. Expects $booking; $runsIn when it started at another time than the slot. --}}
@php
    $clock = fn ($at): string => \App\Models\ProviderSlot::clock($at->setTimezone(\App\Support\IstDate::TIMEZONE)->format('H:i'));
@endphp
<li class="slot-booking">
    @if ($booking->status === \App\Enums\BookingStatus::PendingPayment)
        {{-- Not sent to the provider before it is paid, so no name and no link. --}}
        A customer is paying now
    @else
        <a href="{{ route('seller.booking.show', ['id' => $booking->id]) }}" wire:navigate>{{ $booking->reference }}</a>
        {{ $booking->customer?->name }}
        <span class="badge badge-light-{{ $booking->status->colour() }}">{{ $booking->status->label() }}</span>
    @endif
    <span class="f-light d-block">{{ $runsIn ? 'From '.$clock($booking->starts_at).', may run' : 'May run' }} until {{ $clock($booking->ends_at) }}</span>
</li>
