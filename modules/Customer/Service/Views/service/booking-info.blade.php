{{-- Date, time, place and contact cards. Expects: $booking --}}
@php
    $start = $booking->starts_at->setTimezone(\App\Support\IstDate::TIMEZONE);
    $end = $booking->ends_at->setTimezone(\App\Support\IstDate::TIMEZONE);
    $atCustomer = $booking->location === \App\Enums\ServiceLocation::AtCustomer;
@endphp
<div class="info-grid">
    <div class="info"><span class="ico">&#9638;</span><div><strong>DATE &amp; TIME</strong>
        <small>{{ $start->format('l') }}, {{ \App\Support\IstDate::date($start) }}<br>{{ \App\Support\IstDate::time($start) }} &ndash; {{ \App\Support\IstDate::time($end) }} (at most)</small></div></div>
    <div class="info"><span class="ico">&#8982;</span><div><strong>{{ $atCustomer ? 'SERVICE ADDRESS' : 'PROVIDER ADDRESS' }}</strong>
        <small>{{ $atCustomer ? $booking->address_text : \App\Support\StoreAddress::line($booking->seller) }}</small>
        @if ($booking->location === \App\Enums\ServiceLocation::AtProvider && $booking->seller)
            <x-shop.directions class="info-directions" :url="$booking->seller->directionsUrl()" :name="$booking->seller->store_name" />
        @endif
    </div></div>
    <div class="info"><span class="ico">&#8962;</span><div><strong>{{ $booking->hasSeveralServices() ? 'SERVICES' : 'SERVICE' }}</strong>
        <small>@if ($booking->hasSeveralServices()) @include('customer::service.booking-services') @else {{ $booking->service_name }}<br>{{ $booking->package_name }} &middot; @endif {{ $booking->location->label() }}</small></div></div>
    <div class="info"><span class="ico">&#9742;</span><div><strong>CONTACT NUMBER</strong>
        <small>{{ $booking->contact_phone ?: '—' }}<br>Shared with the provider</small></div></div>
</div>
@if ($booking->answerList() !== [] || $booking->notes)
    <div class="answers">
        @foreach ($booking->answerList() as $row)
            <span><b>{{ $row['label'] }}:</b> {{ $row['answer'] }}</span>
        @endforeach
        @if ($booking->notes) <span><b>Notes:</b> {{ $booking->notes }}</span> @endif
    </div>
@endif
