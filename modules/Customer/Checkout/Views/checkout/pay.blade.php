{{-- Requirements 7.1, 7.3: one online payment for a checkout, a booking or a table booking. --}}
@php
    use App\Support\IstDate;
@endphp
<main id="checkout">
    @push('styles')
        @include('customer::checkout.styles')
    @endpush

    <div class="wrap ckwrap">
        <div class="heading">
            <div class="kicker">Payment</div>
            <h1>{{ $pending ? 'Complete your payment' : 'Payment' }}</h1>
            <p class="sub">
                @if ($table)
                    Table booking {{ $table->reference }} · {{ $table->seller->store_name }}
                @elseif ($booking)
                    Booking {{ $booking->reference }} · {{ $booking->service_name }}
                @else
                    {{ $orders->count() }} {{ Str::plural('store order', $orders->count()) }}, one payment.
                @endif
            </p>
        </div>

        @if ($notice)
            <div class="blocked" role="alert" data-pay-notice>{{ $notice }}</div>
        @endif

        <div class="layout">
            <div>
                <div class="panel ckcard">
                    <h2>{{ $booking || $table ? 'Booking' : 'Orders in this payment' }}</h2>
                    @if ($table)
                        @include('customer::checkout.pay-table')
                    @elseif ($booking)
                        <div class="sumline"><span>{{ $booking->service_name }} — {{ $booking->package_name }}</span><strong>{{ $total->format() }}</strong></div>
                        <div class="sumline"><span>Status</span><strong>{{ $booking->status->label() }}</strong></div>
                    @else
                        @foreach ($orders as $order)
                            <div class="sumline" data-pay-order>
                                <span>{{ $order->seller->store_name }} · {{ $order->order_number }} · {{ $order->statusLabel() }}</span>
                                <strong>{{ $order->grandTotal()->format() }}</strong>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
            <aside class="summary">
                <div class="panel ckcard">
                    <div class="sumline total"><span>Total</span><strong data-pay-total>{{ $total->format() }}</strong></div>
                    @if ($pending)
                        <button type="button" class="place" wire:click="pay" wire:loading.attr="disabled" data-pay-now>
                            <span wire:loading.remove wire:target="pay">Pay {{ $total->format() }}{{ $simulated ? ' (test mode)' : '' }}</span>
                            <span wire:loading wire:target="pay">Opening payment&hellip;</span>
                        </button>
                        @if ($payBy)
                            <p class="sub">Pay by {{ IstDate::dateTime($payBy) }} IST. Unpaid orders are cancelled after that.</p>
                        @endif
                    @else
                        <p class="sub" data-pay-closed>Nothing is waiting for payment here.</p>
                        <a class="btn primary" href="{{ $table ? route('customer.table.show', ['id' => $table->id]) : ($booking ? route('customer.booking', ['id' => $booking->id]) : route('customer.orders')) }}">View {{ $booking || $table ? 'booking' : 'orders' }}</a>
                    @endif
                </div>
            </aside>
        </div>
    </div>

    @script
        <script>
            @include('payment.zo-pay-js')
            $wire.on('zo-pay-open', (event) => window.zoPay(
                event.options,
                (r) => $wire.confirm(r.razorpay_order_id, r.razorpay_payment_id, r.razorpay_signature),
                () => $wire.failed(),
            ));
        </script>
    @endscript
</main>
