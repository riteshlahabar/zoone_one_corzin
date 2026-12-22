{{-- live-counts for a service store: the same four tiles, of bookings. Polls on its own. --}}
<div class="statgrid" wire:poll.15s>
    @if ($worksList)
    <x-panel.stat-card label="Waiting on you" :value="$waiting"
        :hint="$waiting === 0 ? 'No bookings to answer right now' : 'New bookings and open proposals'"
        icon="fa-bell"
        :tone="$waiting > 0 ? 'danger' : 'warning'"
        :href="route('seller.booking.index')" />
    <x-panel.stat-card label="In progress" :value="$inProgress"
        hint="Confirmed or started, not yet completed"
        icon="fa-screwdriver-wrench"
        tone="primary" />
    <x-panel.stat-card label="Today's bookings" :value="$todayBookings"
        hint="Appointments for today (IST)"
        icon="fa-calendar-check"
        tone="info" />
    @endif
    @if ($seesEarnings)
    <x-panel.stat-card label="Today's earnings" :value="$today->net->format()"
        :hint="$today->countLabel(' today', true)"
        icon="fa-indian-rupee-sign"
        tone="success"
        :href="route('seller.payout.index')" />
    @endif
</div>
