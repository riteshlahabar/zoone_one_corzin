{{--
    customer::order.confirmation — content from zoone_one_order_confirmation.html.

    Content from inside that file's <main> only. The "Demo paid" chips, the
    discount and tax rows and the XXXX-4321 card line are gone: the orders
    table has no coupon, tax or payment-instrument column, and inventing one on
    a receipt would be the worst possible place to guess.
--}}
<main id="order-confirmation">
    <div class="wrap">
        <section class="success">
            <div class="check" aria-hidden="true">&#10003;</div>
            <div class="kicker">
                {{ $stopped ? 'This order is closed' : 'Order placed successfully' }}
            </div>
            <h1>{{ $stopped ? $headline : 'Thank you for your order!' }}</h1>
            <p>
                @if ($stopped)
                    Nothing further is owed on this order.
                @else
                    {{ $order->seller->store_name }} has your order and is getting it ready for you.
                @endif
            </p>

            <div class="orderid">
                Order number
                <strong id="order-number">{{ $order->order_number }}</strong>
                <button type="button" class="copy" onclick="copyOrderNumber()">COPY</button>
            </div>

            <div class="confirmactions">
                <a class="btn primary" href="{{ route('customer.order', ['id' => $order->id]) }}">View order details &rarr;</a>
                <a class="btn light" href="{{ route('customer.home') }}">Continue shopping</a>
            </div>
        </section>

        <div class="layout">
            <div class="stack">
                <section class="panel">
                    <div class="cardhead">
                        <h2>Delivery progress</h2>
                        <span class="state {{ $tone }}">{{ $order->status->label() }}</span>
                    </div>
                    @include('customer::order._timeline')
                    @unless ($stopped)
                        <div class="note">
                            <b>What happens next:</b> {{ $order->seller->store_name }} accepts the order, prepares it
                            and then {{ $order->needsDeliveryAddress() ? 'sends it to your address' : 'has it ready for collection' }}.
                            You can follow every step on the tracking screen.
                        </div>
                    @endunless
                </section>

                <section class="panel">
                    <div class="cardhead">
                        <h2>Items in your order</h2>
                        <span class="hint">{{ $order->lines->count() }} {{ Str::plural('item', $order->lines->count()) }} &middot; 1 store</span>
                    </div>
                    @include('customer::order._lines')
                </section>
            </div>

            <div class="stack">
                @include('customer::order._summary')
                @include('customer::order._address')

                <section class="panel">
                    <div class="cardhead"><h2>Need help?</h2></div>
                    <div class="detailrow">
                        <div class="ico" aria-hidden="true">?</div>
                        <div>
                            <b>We are here for you</b>
                            <p>For anything about this order, call {{ $order->seller->store_name }} on {{ $order->seller->phone }}.</p>
                        </div>
                    </div>
                    <div class="actionslist">
                        <a class="btn light" href="{{ route('customer.order.tracking', ['id' => $order->id]) }}">Track this order</a>
                        <a class="btn ghost" href="{{ route('customer.orders') }}">All my orders</a>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>

@push('styles')
    @include('customer::order._styles')
    <style>
        #order-confirmation{padding:34px 0 60px;background:linear-gradient(135deg,var(--surface),#F2F4FA 60%,#FFF8EF)}
        .success{text-align:center;background:var(--white);border:1px solid var(--line);border-radius:var(--radius);padding:35px 25px 31px;box-shadow:var(--shadow);position:relative;overflow:hidden;margin-bottom:20px}
        .success::before{content:"";position:absolute;left:0;right:0;top:0;height:5px;background:linear-gradient(90deg,var(--orange),var(--purple2),var(--green))}
        .success h1{font-family:var(--font-display);font-size:36px;letter-spacing:-1.7px;color:var(--navy);margin:10px 0}
        .success p{font-size:13px;color:var(--muted);margin:0}
        .check{width:68px;height:68px;border-radius:50%;display:grid;place-items:center;margin:0 auto 16px;background:rgba(22,134,91,.10);color:var(--green);font-size:34px;font-weight:800;box-shadow:0 0 0 9px rgba(22,134,91,.045)}
        .orderid{display:inline-flex;align-items:center;gap:9px;margin-top:19px;padding:10px 14px;border:1px dashed #CFC8E6;background:var(--purple-soft);border-radius:10px;font-size:11px;color:var(--muted)}
        .orderid strong{color:var(--purple);letter-spacing:.5px}
        .copy{border:0;background:var(--white);color:var(--purple);border-radius:6px;padding:5px 8px;font-size:9px;font-weight:800}
        .confirmactions{display:flex;justify-content:center;gap:11px;margin-top:22px;flex-wrap:wrap}

        @media (max-width:560px){
            .success{padding:29px 14px 24px}
            .success h1{font-size:27px}
            .check{width:59px;height:59px;font-size:29px}
            .confirmactions{flex-direction:column}
            .confirmactions .btn{width:100%}
        }
    </style>
@endpush

@push('scripts')
    <script>
        /* The design's COPY button. notify() is the shell's shared toast. */
        function copyOrderNumber() {
            var number = document.getElementById('order-number').textContent.trim();

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(number).then(function () {
                    notify('Order number copied');
                }).catch(function () {
                    notify('Order number: ' + number);
                });

                return;
            }

            notify('Order number: ' + number);
        }
    </script>
@endpush
