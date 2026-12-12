{{-- Requirement 6.13: 7-day expiry reminder for one store. --}}
<x-mail::message>
# Your subscription ends soon

The **{{ $subscription->plan_name }}** plan for **{{ $storeName }}** ends on
**{{ $subscription->ends_at->timezone('Asia/Kolkata')->format('d-m-Y') }}**.

@if ($subscription->auto_renew)
Automatic renewal is on, so it will renew by itself. Nothing else is needed.
@else
Renew it from the Seller Panel to keep the store live. After it ends the store
stays visible for a {{ $graceDays }}-day grace period, and is then unpublished.
Existing orders and bookings stay manageable.
@endif

<x-mail::button :url="route('seller.subscription.index')">
Open subscription
</x-mail::button>
</x-mail::message>
