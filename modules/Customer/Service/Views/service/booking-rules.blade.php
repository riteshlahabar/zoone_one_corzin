{{-- The store's cancel / reschedule rules (App\Booking\BookingRules), one line each. Expects $rules; optional $class. --}}
@foreach ($rules->customerLines() as $line)
    <div class="{{ $class ?? 'policy' }}" data-booking-rule>{{ $line }}</div>
@endforeach
