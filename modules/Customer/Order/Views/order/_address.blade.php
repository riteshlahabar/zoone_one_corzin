{{--
    Where the order is going. The address is the order's own snapshot, not a
    join to the address book: editing a saved address must never rewrite where
    a past order went. A pickup order has no address, so it says so instead of
    rendering empty lines.

    Expects: $order
--}}
<section class="panel">
    <div class="cardhead">
        <h2>{{ $order->needsDeliveryAddress() ? 'Delivery address' : \App\Support\DeliveryText::PICKUP }}</h2>
    </div>

    @if ($order->needsDeliveryAddress() && filled($order->deliveryAddress()))
        <div class="detailrow">
            <div class="ico" aria-hidden="true">&#8962;</div>
            <div>
                <b>{{ $order->delivery_name }}</b>
                <p>{{ $order->deliveryAddress() }}<br>{{ $order->delivery_phone }}</p>
            </div>
        </div>
    @else
        <div class="detailrow">
            <div class="ico" aria-hidden="true">&#9635;</div>
            <div>
                <b>Collect from {{ $order->seller->store_name }}</b>
                <p>{{ $order->seller->address_line }}, {{ $order->seller->city }} {{ $order->seller->pincode }}<br>{{ $order->seller->phone }}</p>
            </div>
        </div>
    @endif
</section>
