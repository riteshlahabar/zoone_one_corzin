{{-- Order number, placed / delivered dates (IST) and status. Expects: $order --}}
<div class="orderhead">
    <div>
        <div class="orderid">Order #{{ $order->order_number }}</div>
        <div class="date">
            @if ($order->placed_at) Placed on {{ \App\Support\IstDate::date($order->placed_at) }} @endif
            @if ($order->delivered_at) &middot; Delivered on {{ \App\Support\IstDate::date($order->delivered_at) }} @endif
        </div>
    </div>
    <span class="status">{{ $order->status->label() }}</span>
</div>
