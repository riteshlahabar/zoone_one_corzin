@php
    use App\Support\IstDate;
    $waiting = $pending->total() + $pendingBookings->total() + $pendingTables->total();
@endphp
{{-- Completed bookings and table bookings, then delivered order lines, without a review. Expects: $pending, $pendingBookings, $pendingTables --}}
<div class="panel rv-block">
    <div class="panelhead">
        <div>
            <h2>Pending reviews</h2>
            <p class="sub">Your completed bookings and delivered orders waiting for feedback.</p>
        </div>
        <span class="pill">{{ $waiting }} to review</span>
    </div>

    @foreach ($pendingBookings as $booking)
        <div class="rv-row" wire:key="pending-booking-{{ $booking->id }}">
            <div>
                <strong>{{ $booking->service_name }} &middot; {{ $booking->seller?->store_name }}</strong>
                <small>Booking {{ $booking->reference }}
                    @if ($booking->completed_at)
                        &middot; Completed {{ IstDate::date($booking->completed_at) }}
                    @endif
                </small>
            </div>
            <button type="button" class="btn primary" wire:click="startBookingReview({{ (int) $booking->id }})"
                wire:loading.attr="disabled">Write a review</button>
        </div>
    @endforeach
    @include('customer::engagement.pager', ['paginator' => $pendingBookings, 'pageName' => 'pendingBookings'])

    @foreach ($pendingTables as $visit)
        <div class="rv-row" wire:key="pending-table-{{ $visit->id }}">
            <div>
                <strong>Table booking &middot; {{ $visit->seller?->store_name }}</strong>
                <small>Booking {{ $visit->reference }} &middot; Visited {{ IstDate::date($visit->starts_at) }}</small>
            </div>
            <button type="button" class="btn primary" wire:click="startTableBookingReview({{ (int) $visit->id }})"
                wire:loading.attr="disabled">Rate your visit</button>
        </div>
    @endforeach
    @include('customer::engagement.pager', ['paginator' => $pendingTables, 'pageName' => 'pendingTables'])

    @foreach ($pending as $line)
        <div class="rv-row" wire:key="pending-{{ $line->id }}">
            <div>
                <strong>{{ $line->item_name }} &middot; {{ $line->order?->seller?->store_name }}</strong>
                <small>Order {{ $line->order?->order_number }}
                    @if ($line->order?->delivered_at)
                        &middot; Delivered {{ IstDate::date($line->order->delivered_at) }}
                    @endif
                </small>
            </div>
            <button type="button" class="btn primary"
                wire:click="startReview({{ (int) $line->order_id }}, {{ (int) $line->item_id }}, @js((string) $line->item_name))">Write a review</button>
        </div>
    @endforeach
    @include('customer::engagement.pager', ['paginator' => $pending, 'pageName' => 'pending'])

    @if ($waiting === 0)
        <p class="sub">Nothing waiting. Completed bookings and delivered orders show up here so you can review them.</p>
    @endif
</div>
