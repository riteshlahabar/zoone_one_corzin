{{--
    customer::order.tracking — content from zoone_one_order_tracking.html.

    Content from inside that file's <main> only. "Track another order" is a real
    search of the signed-in customer's own history, so it can only ever find
    their orders. The design's carrier-style updates become the status trail the
    state machine has actually written: no rider, no live position and no
    expected-delivery window, because the domain stores none of those.
--}}
<main id="order-tracking">
    <div class="wrap">
        <nav class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            <a href="{{ route('customer.orders') }}">My Orders</a> &nbsp;/&nbsp;
            <b>Tracking</b>
        </nav>

        <a class="back" href="{{ route('customer.order', ['id' => $order->id]) }}">&larr; Back to order details</a>

        <div class="pagehead">
            <div>
                <div class="kicker">Your order, your way</div>
                <h1>Track your order</h1>
                <div class="sub">Follow your order from the store to your doorstep.</div>
            </div>
        </div>

        <section class="lookup">
            <div>
                <h2>Track another order</h2>
                <p>Enter the order number printed on your receipt.</p>
            </div>
            <form class="lookupform" wire:submit="trackLookup">
                <div class="field" data-field="lookup">
                    <label for="lookup" class="sr-only">Order number<span class="req">*</span></label>
                    <input id="lookup" type="text" autocomplete="off" wire:model="lookup" placeholder="ZO-261204-K7M2QP">
                    @error('lookup')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
                <button type="submit" class="btn primary">Track order &rarr;</button>
            </form>
        </section>

        <div class="layout">
            <div class="stack">
                <section class="panel">
                    <div class="orderbar">
                        <div>
                            <b>Order {{ $order->order_number }}</b>
                            <small>
                                {{ $order->placed_at ? 'Placed '.\App\Support\IstDate::dateTime($order->placed_at).' IST' : 'Awaiting payment' }}
                                &middot; {{ $order->lines->count() }} {{ Str::plural('item', $order->lines->count()) }}
                            </small>
                        </div>
                        <span class="state {{ $tone }}">{{ $order->status->label() }}</span>
                    </div>

                    <div class="cardhead trackinghead">
                        <h2>Shipment tracking</h2>
                        <span class="hint">{{ $headline }}</span>
                    </div>

                    @include('customer::order._lines')
                    @include('customer::order._timeline')
                </section>

                <section class="panel">
                    <div class="cardhead">
                        <h2>Tracking updates</h2>
                        <span class="hint">From this order's own record</span>
                    </div>

                    @if ($order->placed_at)
                        <div class="event">
                            <div class="eventicon" aria-hidden="true">&#10003;</div>
                            <div>
                                <b>Order placed successfully</b>
                                <p>{{ \App\Support\IstDate::dateTime($order->placed_at) }} IST &middot; sent to {{ $order->seller->store_name }}.</p>
                            </div>
                        </div>
                    @endif

                    @if ($order->status_changed_at)
                        <div class="event">
                            <div class="eventicon" aria-hidden="true">&#9679;</div>
                            <div>
                                <b>{{ $order->status->label() }}</b>
                                <p>
                                    {{ \App\Support\IstDate::dateTime($order->status_changed_at) }} IST
                                    @if (filled($order->status_reason))
                                        &middot; {{ $order->status_reason }}
                                    @endif
                                </p>
                            </div>
                        </div>
                    @endif

                    @if ($order->delivered_at)
                        <div class="event">
                            <div class="eventicon" aria-hidden="true">&#10003;</div>
                            <div>
                                <b>Delivered</b>
                                <p>{{ \App\Support\IstDate::dateTime($order->delivered_at) }} IST.</p>
                            </div>
                        </div>
                    @endif

                    @if (! $order->placed_at && ! $order->status_changed_at)
                        <p class="hint">No updates yet. This order is still waiting for payment.</p>
                    @endif
                </section>
            </div>

            <div class="stack">
                @if ($order->needsDeliveryAddress() && filled($order->deliveryAddress()))
                    <section class="panel">
                        <div class="cardhead"><h2>Delivery destination</h2></div>
                        <div class="mapmock" aria-hidden="true">
                            <div class="road"></div>
                            <div class="road r2"></div>
                            <div class="road r3"></div>
                            <div class="pin"><span>&#8982;</span></div>
                            <div class="maplabel">Delivery area &middot; {{ $order->delivery_city }} {{ $order->delivery_pincode }}</div>
                        </div>
                        <div class="detailrow">
                            <div class="ico" aria-hidden="true">&#8962;</div>
                            <div>
                                <b>{{ $order->delivery_name }}</b>
                                <p>{{ $order->deliveryAddress() }}<br>{{ $order->delivery_phone }}</p>
                            </div>
                        </div>
                    </section>
                @else
                    @include('customer::order._address')
                @endif

                <section class="panel">
                    <div class="cardhead"><h2>Order details</h2></div>
                    <div class="detailrow">
                        <div class="ico" aria-hidden="true">&#9635;</div>
                        <div><b>Order total</b><p>{{ $order->grandTotal() }}</p></div>
                    </div>
                    <div class="detailrow">
                        <div class="ico" aria-hidden="true">&#9831;</div>
                        <div><b>Fulfilment</b><p>{{ $order->delivery_type->label() }} &middot; {{ $order->seller->store_name }}</p></div>
                    </div>
                    <div class="detailrow">
                        <div class="ico" aria-hidden="true">&#9742;</div>
                        <div>
                            <b>Need assistance?</b>
                            <p>Call the store on {{ $order->seller->phone }}.</p>
                        </div>
                    </div>
                    <div class="actionslist">
                        <a class="btn light" href="{{ route('customer.order', ['id' => $order->id]) }}">Order details</a>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>

@push('styles')
    @include('customer::order._styles')
    <style>
        #order-tracking{padding:30px 0 60px;background:linear-gradient(135deg,var(--surface),#F2F4FA 60%,#FFF8EF)}
        .lookup{background:linear-gradient(115deg,var(--navy),#352174);color:var(--white);padding:23px;border-radius:var(--radius-md);display:flex;align-items:center;justify-content:space-between;gap:20px;box-shadow:0 15px 35px rgba(23,27,80,.19);margin-bottom:21px}
        .lookup h2{font-family:var(--font-display);font-size:16px;margin:0 0 6px}
        .lookup p{font-size:10px;color:#D3D1E6;margin:0}
        .lookupform{display:flex;gap:8px;align-items:flex-start;min-width:42%}
        .lookupform .field{margin:0;flex:1;min-width:0}
        .lookupform .field input{background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.25);color:var(--white)}
        .lookupform .field input::placeholder{color:#DEDBED}
        .lookupform .field-error{color:#FFD9D9}
        .trackinghead{margin-top:18px}
        .orderbar{display:flex;align-items:center;justify-content:space-between;gap:10px;padding-bottom:15px;border-bottom:1px solid var(--line)}
        .orderbar b{font-size:12px;color:var(--navy)}
        .orderbar small{display:block;color:var(--muted);font-size:10px;margin-top:5px}
        .event{display:flex;gap:11px;margin:14px 0}
        .eventicon{width:27px;height:27px;border-radius:9px;background:rgba(22,134,91,.10);color:var(--green);display:grid;place-items:center;font-size:12px;flex:none}
        .event b{font-size:10px;color:var(--navy)}
        .event p{font-size:9px;color:var(--muted);margin:4px 0 0;line-height:1.5}
        .mapmock{height:180px;border-radius:13px;background:linear-gradient(135deg,#EEF2E9,#E3EEE8);position:relative;overflow:hidden;margin-bottom:13px}
        .road{position:absolute;height:13px;background:var(--white);transform:rotate(-25deg);width:130%;top:70px;left:-20px}
        .road.r2{transform:rotate(35deg);top:125px;left:-15px;height:10px}
        .road.r3{transform:rotate(83deg);top:30px;left:54%;width:100%;height:8px}
        .pin{position:absolute;left:61%;top:45px;background:var(--purple);color:var(--white);width:31px;height:31px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);display:grid;place-items:center}
        .pin span{transform:rotate(45deg);font-size:13px}
        .maplabel{position:absolute;bottom:11px;left:12px;background:rgba(255,255,255,.88);padding:6px 9px;border-radius:7px;font-size:9px;color:var(--muted)}

        @media (max-width:860px){
            .lookup{align-items:flex-start;flex-direction:column}
            .lookupform{width:100%}
        }
    </style>
@endpush
