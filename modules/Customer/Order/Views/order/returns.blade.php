{{--
    customer::order.returns — content from zoone_one_returns_refunds.html.

    Taken from inside that file's <main> only; header, footer and demo nav come
    from the shell. Every value is the live order's: its lines (one store per
    order in this domain), the window from config/refunds.php, and the item /
    store return policy the seller wrote.
--}}
<div id="order-returns">
    <main class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.account') }}">My Account</a> &nbsp; / &nbsp;
            <a href="{{ route('customer.orders') }}">My Orders</a> &nbsp; / &nbsp;
            <a href="{{ route('customer.order', ['id' => $order->id]) }}">{{ $order->order_number }}</a> &nbsp; / &nbsp;
            <b>Returns &amp; Refunds</b>
        </div>

        <div class="heading">
            <div>
                <div class="eyebrow">Order support</div>
                <h1>Returns &amp; Refunds</h1>
                <p>Tell us what went wrong. We’ll help you with the next steps.</p>
            </div>
            <a class="help" href="{{ route('customer.account.help') }}">Need help? Contact support &#8599;</a>
        </div>

        @if (session('success'))
            <div class="toast" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="toast bad" role="alert">{{ session('error') }}</div>
        @endif

        <div class="layout">
            <section class="panel">
                {{-- Newest first; while one waits for a decision the form is closed. --}}
                @foreach ($order->refundRequests->reverse() as $raised)
                    @include('customer::order._returns-request', ['refundRequest' => $raised])
                @endforeach
                @if ($eligible)
                    @include('customer::order._returns-form')
                @elseif ($order->refundRequests->isNotEmpty())
                    @include('customer::order._returns-orderhead')
                    @if ($order->refundRequests->last()->isPending() && $order->lines->count() > 1)
                        <p class="hint">You can ask for another product of this order once this request is decided.</p>
                    @endif
                    <div class="actions">
                        <a class="secondary" href="{{ route('customer.order', ['id' => $order->id]) }}">Back to order</a>
                    </div>
                @else
                    <h2>Returns are not open for this order</h2>
                    <p class="sub">{{ $blockedReason }}</p>
                    @include('customer::order._returns-orderhead')
                    <div class="actions">
                        <a class="secondary" href="{{ route('customer.order', ['id' => $order->id]) }}">Back to order</a>
                    </div>
                @endif
            </section>

            @include('customer::order._returns-aside')
        </div>
    </main>
</div>

@push('styles')
    @include('customer::order._returns-styles')
@endpush
