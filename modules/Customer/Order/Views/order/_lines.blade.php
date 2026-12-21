{{--
    The store block and its line items, from the order-details design.

    One block, not the design's two: an order belongs to exactly one store in
    this domain — a basket spanning two sellers becomes two orders, because
    acceptance, dispatch and payout are all per store. Each line renders from
    its own snapshot (name, unit, quantity, line total), never from today's
    catalog, so a repriced item cannot rewrite a past receipt.

    Expects: $order
--}}
<div class="vendor">
    <div class="vendorhead">
        <div>
            <div class="vendorname">{{ $order->seller->store_name }}</div>
            <small>Order {{ $order->order_number }} &middot; {{ $order->delivery_type->customerLabel() }}</small>
        </div>
        @if (Route::has('customer.store'))
            <a class="textlink" href="{{ route('customer.store', ['id' => $order->seller_id]) }}">Visit store &rarr;</a>
        @endif
    </div>

    @php $refund = $order->refundGiven(); @endphp
    @foreach ($order->lines as $line)
        <div class="item">
            @include('customer::order._thumb', ['photo' => \App\Support\ItemPhotoUrl::smallForItem($line->item), 'name' => $line->item_name])
            <div class="info">
                <b>{{ $line->item_name }}</b>
                <small>{{ $line->unit_label }} &middot; Qty {{ $line->quantity }} &middot; {{ $line->unitPrice() }} each</small>
                @if ($refunded = $refund?->line($line))
                    <small style="color:var(--red)">Refunded &times; {{ $refunded->qty }}: {{ $refunded->amount() }}</small>
                @endif
            </div>
            <div class="price">{{ $line->lineTotal() }}</div>
        </div>
    @endforeach

    <div class="vendorfoot">
        <span>{{ $order->lines->count() }} {{ Str::plural('item', $order->lines->count()) }}</span>
        <span>Items total <b>{{ $order->itemsTotal() }}</b></span>
    </div>
</div>
