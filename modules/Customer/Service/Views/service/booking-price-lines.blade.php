{{-- The price of each service, or of the one package. Expects: $booking, $row (the page's row class) --}}
@if ($booking->hasSeveralServices())
    @foreach ($booking->services as $line)
        <div class="{{ $row }}"><span>{{ $line->service_name }} &middot; {{ $line->package_name }}</span><b>{{ $line->price()->format() }}</b></div>
    @endforeach
@else
    <div class="{{ $row }}"><span>{{ $booking->package_name }}</span><b>{{ $booking->price_label }}</b></div>
@endif
@unless ($booking->visitFee()->isZero())
    <div class="{{ $row }}"><span>Visit fee{{ $booking->hasSeveralServices() ? ' (charged once)' : '' }}</span><b>{{ $booking->visitFee()->format() }}</b></div>
@endunless
