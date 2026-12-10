{{--
    Side column: the request journey, the refund summary (live while choosing,
    the stored requested amount once raised) and the return policy the seller
    wrote — per item where set, else the store's.
    Expects: $order, $refundRequest, $summary, $windowDays, $closesAt
--}}
@php
    $requested = $refundRequest?->requestedAmount();
    $count = $refundRequest ? $refundRequest->lines->count() : $summary['count'];
    $value = $refundRequest ? ($requested ?? \App\Support\Money::zero()) : \App\Support\Money::fromPaise($summary['paise']);
    $itemPolicies = $order->lines->filter(fn ($line) => filled($line->item?->return_policy));
@endphp
<aside>
    <div class="panel sidecard">
        <h2>What happens next?</h2>
        <p class="sub">Your request journey</p>
        <div class="steps">
            <div class="step"><div class="num">1</div><div><strong>Request submitted</strong><p>We create a request ID and show it on this page and on your order.</p></div></div>
            <div class="step"><div class="num">2</div><div><strong>Seller review</strong><p>{{ $order->seller->store_name }} reviews the request and may call you for details.</p></div></div>
            <div class="step"><div class="num">3</div><div><strong>Pickup or resolution</strong><p>If approved, pickup, replacement or refund steps will be shared.</p></div></div>
            <div class="step"><div class="num">4</div><div><strong>Refund processed</strong><p>Approved refunds go back to the original payment method; cash orders are refunded by the store.</p></div></div>
        </div>
    </div>

    <div class="panel sidecard">
        <h2>Refund summary</h2>
        <p class="sub">From the prices charged on this order</p>
        <div class="sumrow"><span>Selected items</span><b>{{ $count }} {{ Str::plural('item', $count) }}</b></div>
        <div class="sumrow"><span>Selected item value</span><b>{{ $value->format() }}</b></div>
        <div class="sumtotal"><span>Estimated item value</span><span>{{ $value->format() }}</span></div>
        <div class="hint" style="margin-top:10px">Final eligible refund may vary after review, up to the order total of {{ $order->grandTotal()->format() }}.</div>
    </div>

    <div class="panel">
        <h2>Return policy</h2>
        <div class="policy">
            <strong>
                Requests open for {{ $windowDays }} {{ Str::plural('day', $windowDays) }} after delivery
                @if ($closesAt) &middot; until {{ \App\Support\IstDate::dateTime($closesAt) }} IST @endif
            </strong>
            <p>{{ $order->seller->return_policy ?: $order->seller->store_name.' has not published a return policy.' }}</p>
        </div>
        @foreach ($itemPolicies as $line)
            <div class="policy">
                <strong>{{ $line->item_name }}</strong>
                <p>{{ $line->item->return_policy }}</p>
            </div>
        @endforeach
        <p class="support">Questions about this order? Call the store on {{ $order->seller->phone }} or visit the <a href="{{ route('customer.account.help') }}">Help Centre</a>.</p>
    </div>
</aside>
