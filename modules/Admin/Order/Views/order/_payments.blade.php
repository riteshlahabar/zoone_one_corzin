@php
    use App\Support\IstDate;
@endphp
{{-- Every attempt, failures included. A declined card is part of the order's
     history, so a retry sits beside it rather than replacing it — which is
     what makes this screen the place a disputed payment is reconciled. --}}
<div class="table-responsive">
    <table class="table table-bordernone">
        <thead class="bg-light">
            <tr>
                <th scope="col">Attempt</th>
                <th scope="col">Gateway</th>
                <th scope="col" class="text-end">Amount</th>
                <th scope="col">Status</th>
                <th scope="col">Reference</th>
                <th scope="col">When</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($order->payments as $payment)
                <tr>
                    <td>#{{ $payment->id }}</td>
                    <td>{{ $payment->gatewayLabel() }}</td>
                    <td class="text-end">{{ $payment->amount()->format() }}</td>
                    <td>
                        <span class="badge badge-light-{{ $payment->status->colour() }}">
                            {{ $payment->status->label() }}
                        </span>
                        @if ($payment->isPartRefunded())
                            <span class="text-danger f-12 d-block">{{ $order->refundedAmount()->format() }} refunded</span>
                        @endif
                        @if ($payment->failure_reason)
                            <span class="f-light f-12 d-block">{{ $payment->failure_reason }}</span>
                        @endif
                    </td>
                    <td class="f-12">
                        {{ $payment->gateway_payment_id ?: $payment->gateway_order_id }}
                        @if ($payment->gateway_refund_id)
                            @forelse ($order->approvedRefunds()->whereNotNull('gateway_refund_id') as $productRefund)
                                <span class="f-light d-block">refund {{ $productRefund->gateway_refund_id }}: {{ $productRefund->approvedAmount()?->format() }}</span>
                            @empty
                                <span class="f-light d-block">refund {{ $payment->gateway_refund_id }}</span>
                            @endforelse
                        @endif
                    </td>
                    <td class="f-12">
                        @if ($payment->refunded_at)
                            refunded {{ IstDate::dateTime($payment->refunded_at) }}
                        @elseif ($payment->paid_at)
                            paid {{ IstDate::dateTime($payment->paid_at) }}
                        @else
                            opened {{ IstDate::dateTime($payment->created_at) }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="f-light">
                        No payment has been opened on this order yet.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Requirement 7.3: the customer's one payment and every store order in it. --}}
@if ($order->checkout_reference)
    @php
        $siblings = \App\Models\Order::query()->with('seller:id,store_name')
            ->where('checkout_reference', $order->checkout_reference)->orderBy('id')->get();
        $gatewayOrder = $order->payments->firstWhere('gateway_order_id', '!=', null)?->gateway_order_id;
    @endphp
    <div class="mt-3" data-checkout-transaction>
        <h6 class="mb-1">Customer transaction {{ $order->checkout_reference }}</h6>
        <p class="f-light f-12 mb-2">
            {{ $siblings->count() }} store {{ Str::plural('order', $siblings->count()) }}
            · total {{ \App\Support\Money::fromPaise((int) $siblings->sum('grand_total_paise'))->format() }}
            @if ($gatewayOrder) · gateway order {{ $gatewayOrder }} @endif
        </p>
        <ul class="mb-0">
            @foreach ($siblings as $sibling)
                <li>
                    @if ($sibling->id === $order->id)
                        <strong>{{ $sibling->order_number }}</strong>
                    @else
                        <a href="{{ route('admin.order.show', ['id' => $sibling->id]) }}" wire:navigate>{{ $sibling->order_number }}</a>
                    @endif
                    · {{ $sibling->seller?->store_name }} · {{ $sibling->grandTotal()->format() }} · {{ $sibling->status->label() }}
                </li>
            @endforeach
        </ul>
    </div>
@endif
