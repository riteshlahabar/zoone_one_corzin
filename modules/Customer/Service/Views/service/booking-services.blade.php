{{-- What was booked, each service with its package, when there are several. Expects: $booking --}}
@foreach ($booking->services as $line)
    {{ $line->service_name }} &middot; {{ $line->package_name }} ({{ $line->duration()->label() }})<br>
@endforeach
