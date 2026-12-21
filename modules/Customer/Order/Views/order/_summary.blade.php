{{--
    Payment summary. Three rows, because the orders table has three money
    columns a customer is entitled to see: items total, delivery fee and the
    grand total that was charged.

    The coupon row appears only when the order carried a seller coupon.
    Prices are GST-inclusive, so there is no tax row. There is no
    commission or payout row either: that is the marketplace's and the store's
    business. Every figure is integer paise formatted by App\Support\Money.

    Expects: $order
--}}
<section class="panel">
    <div class="cardhead">
        <h2>Payment summary</h2>
        <span class="state {{ $tone }}">{{ $order->statusLabel() }}</span>
    </div>

    <div class="sumrow"><span>Items total</span><b>{{ $order->itemsTotal() }}</b></div>
    <div class="sumrow">
        <span>Delivery charges</span>
        <b>{{ \App\Support\DeliveryText::charge($order->delivery_type, $order->deliveryFee()) }}</b>
    </div>
    @unless ($order->discount()->isZero())
        <div class="sumrow discount">
            <span>Coupon {{ $order->coupon_code }}</span>
            <b>&minus; {{ $order->discount() }}</b>
        </div>
    @endunless
    <div class="sumrow total"><span>Order total</span><strong>{{ $order->grandTotal() }}</strong></div>
    @if ($refund = $order->refundGiven())
        <div class="sumrow">
            <span>Refunded for {{ $refund->products() }}</span>
            <b>&minus; {{ $order->refundedAmount() }}</b>
        </div>
    @endif

    <p class="paynote">
        Placed {{ $order->placed_at ? \App\Support\IstDate::dateTime($order->placed_at).' IST' : '— payment not captured yet' }}
    </p>
</section>
