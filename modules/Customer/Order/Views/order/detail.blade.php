{{--
    customer::order.detail — content from zoone_one_order_details.html.

    Taken from inside that file's <main> only; its header, footer, demo nav and
    "illustrative demo data" footnote are not design. The design's two vendor
    blocks collapse to one (one order, one store in this domain), and its
    discount button is absent because no column, Action or route backs it. The
    return / refund request is real (RequestRefundAction, see _refund). The GST invoice download is real (App\Invoice\GstInvoice).
--}}
<main id="order-detail">
    <div class="wrap">
        <nav class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            <a href="{{ route('customer.orders') }}">My Orders</a> &nbsp;/&nbsp;
            <b>{{ $order->order_number }}</b>
        </nav>

        <a class="back" href="{{ route('customer.orders') }}">&larr; Back to my orders</a>

        @if (session('success'))
            <div class="flash ok" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="flash bad" role="alert">{{ session('error') }}</div>
        @endif

        <div class="pagehead">
            <div>
                <div class="kicker">Your purchase</div>
                <h1>Order details</h1>
                <div class="sub">Your items, what you paid, and where this order is going.</div>
            </div>
            <div class="headactions">
                @if ($order->canBePaidNow())
                    <a class="btn primary" href="{{ route('customer.pay', ['reference' => $order->checkout_reference]) }}" data-pay-link>Pay now</a>
                @endif
                @include('customer::engagement.rate-button', ['checklist' => $checklist, 'class' => 'btn light'])
                <a class="btn light" href="{{ route('customer.order.tracking', ['id' => $order->id]) }}">Track order &rarr;</a>
                @if (app(\App\Invoice\GstInvoice::class)->isAvailable($order))
                    <a class="btn light" href="{{ route('customer.order.invoice', ['id' => $order->id]) }}">Download invoice</a>
                @endif
                @if (Route::has('customer.catalog') || Route::has('customer.home'))
                    <a class="btn primary" href="{{ route('customer.home') }}">Shop again</a>
                @endif
            </div>
        </div>

        <section class="overview">
            <div>
                <div class="label">
                    Order number &middot;
                    {{ $order->placed_at ? 'placed '.\App\Support\IstDate::dateTime($order->placed_at).' IST' : 'awaiting payment' }}
                </div>
                <h2>{{ $order->order_number }}</h2>
                <p>
                    {{ $order->lines->count() }} {{ Str::plural('item', $order->lines->count()) }}
                    &middot; {{ $order->seller->store_name }}
                    &middot; {{ $order->delivery_type->customerLabel() }}
                </p>
            </div>
            <span class="state {{ $tone }}">&#9679; {{ $headline }}</span>
        </section>

        <div class="layout">
            <div class="stack">
                <section class="panel">
                    <div class="cardhead">
                        <h2>Items ordered</h2>
                        <span class="hint">Prices as charged on the day</span>
                    </div>
                    @include('customer::order._lines')
                </section>

                <section class="panel">
                    <div class="cardhead">
                        <h2>Order activity</h2>
                        <span class="hint">{{ $order->statusLabel() }}</span>
                    </div>
                    @include('customer::order._timeline')
                </section>
            </div>

            <div class="stack">
                @include('customer::order._summary')
                @include('customer::order._address')

                <section class="panel">
                    <div class="cardhead"><h2>Order support</h2></div>
                    <div class="detailrow">
                        <div class="ico" aria-hidden="true">?</div>
                        <div>
                            <b>Questions about this order?</b>
                            <p>Call the store on {{ $order->seller->phone }} for anything about your items or your delivery.</p>
                        </div>
                    </div>

                    @if ($cancellable)
                        @if (! $cancelling)
                            <div class="actionslist">
                                <button type="button" class="btn ghost" wire:click="askToCancel">Request cancellation</button>
                            </div>
                        @else
                            <div class="field" data-field="cancelReason">
                                <label for="cancel-reason">Why are you cancelling?<span class="req">*</span></label>
                                <textarea id="cancel-reason" rows="3" wire:model.blur="cancelReason"
                                    placeholder="The store is shown exactly what you write here."></textarea>
                                @error('cancelReason')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="actionslist">
                                <button type="button" class="btn primary" wire:click="cancelOrder">Cancel this order</button>
                                <button type="button" class="btn light" wire:click="dismissCancel">Keep my order</button>
                            </div>
                        @endif
                    @elseif ($refundable || $order->refundRequests->isNotEmpty())
                        @include('customer::order._refund')
                    @else
                        <p class="hint">
                            This order can no longer be cancelled from here. Call the store if something is wrong.
                        </p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</main>

@push('styles')
    @include('customer::order._styles')
    <style>
        #order-detail{padding:0 0 60px;background:linear-gradient(135deg,var(--surface),#F2F4FA 60%,#FFF8EF)}
    </style>
@endpush
