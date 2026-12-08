{{-- The provider block. Expects: $booking --}}
<div class="provider">
    <span class="monogram">{{ mb_substr((string) $booking->seller?->store_name, 0, 1) }}</span>
    <div><strong>{{ $booking->seller?->store_name }}</strong><small>{{ $booking->service?->category?->name }} &middot; {{ $booking->seller?->city }}</small></div>
    <span class="verified">&check; VERIFIED</span>
</div>
