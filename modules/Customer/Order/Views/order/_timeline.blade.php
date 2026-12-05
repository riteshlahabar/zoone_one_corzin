{{--
    The four-step progress strip. Every value comes from
    DerivesOrderProgress::milestones(), which reads OrderStatus — the view
    decides nothing about where an order has got to.

    Expects: $milestones, $stopped, $order, $headline
--}}
@if ($stopped)
    <div class="note">
        <b>{{ $headline }}.</b>
        @if (filled($order->status_reason))
            {{ $order->status_reason }}
        @else
            This order is closed, so there is no delivery left to follow.
        @endif
        @if ($order->status_changed_at)
            <br>Updated {{ \App\Support\IstDate::dateTime($order->status_changed_at) }} IST.
        @endif
    </div>
@else
    <div class="timeline">
        @foreach ($milestones as $milestone)
            <div class="milestone {{ $milestone['state'] }}">
                <div class="dot">{{ $milestone['step'] }}</div>
                <b>{{ $milestone['label'] }}</b>
                <small>{{ $milestone['caption'] }}</small>
            </div>
        @endforeach
    </div>
@endif
