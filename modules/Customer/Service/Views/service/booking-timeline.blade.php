{{-- Four-stage status line used on the booking pages. Expects: $booking --}}
@php
    $stage = $booking->status->stage();
    $stopped = $stage === 0;
    $steps = [['Booking placed', 'Request received'], ['Provider confirms', 'Accepts the booking'], ['Service started', 'On the day'], ['Service completed', 'Pay the provider']];
@endphp
<div class="timeline">
    @foreach ($steps as $i => [$title, $hint])
        @php($done = ! $stopped && $i + 1 <= $stage)
        <div class="stage {{ $done ? '' : 'pending' }}">
            <div class="dot">{!! $done ? '&check;' : $i + 1 !!}</div>
            <strong>{{ $title }}</strong>
            <small>{{ $done ? 'Done' : ($stopped ? '—' : $hint) }}</small>
        </div>
    @endforeach
</div>
