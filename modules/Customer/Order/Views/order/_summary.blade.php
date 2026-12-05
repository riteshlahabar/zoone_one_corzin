{{--
    Payment summary. Three rows, because the orders table has three money
    columns a customer is entitled to see: items total, delivery fee and the
    grand total that was charged.

    There is no discount row and no tax row — no coupon or tax column exists,
    and a zero line nothing writes would be a lie on a receipt. There is no
    commission or payout row either: that is the marketplace's and the store's
    business. Every figure is integer paise formatted by App\Support\Money.

    Expects: $order
--}}
<section class="panel">
    <div class="cardhead">
        <h2>Payment summary</h2>
        <span class="state {{ $tone }}">{{ $order->status->label() }}</span>
    </div>

    <div class="sumrow"><span>Items total</span><b>{{ $order->itemsTotal() }}</b></div>
    <div class="sumrow">
        <span>Delivery charges</span>
        <b>{{ $order->deliveryFee()->isZero() ? 'Free' : $order->deliveryFee() }}</b>
    </div>
    <div class="sumrow total"><span>Order total</span><strong>{{ $order->grandTotal() }}</strong></div>

    <p class="paynote">
        Placed {{ $order->placed_at ? \App\Support\IstDate::dateTime($order->placed_at).' IST' : '— payment not captured yet' }}
    </p>
</section>
