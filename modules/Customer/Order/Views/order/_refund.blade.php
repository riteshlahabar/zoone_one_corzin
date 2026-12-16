{{-- Return / refund on a delivered order, inside "Order support": each raised request with its products and status, and the link to ask for what is still open. --}}
@foreach ($order->refundRequests as $refundRequest)
    <div class="detailrow" wire:key="request-{{ $refundRequest->id }}">
        <div class="ico" aria-hidden="true">&#8634;</div>
        <div>
            <b>Request #{{ $refundRequest->id }}: {{ $refundRequest->status->label() }}</b>
            <p>
                {{ $refundRequest->request_type->label() }} &middot; {{ $refundRequest->reason->label() }},
                raised {{ \App\Support\IstDate::dateTime($refundRequest->created_at) }} IST.
                <br>{{ \App\Support\Refund\RefundQuote::for($order, $refundRequest)->products() }}
                @if ($refundRequest->approvedAmount())
                    &middot; {{ $refundRequest->approvedAmount()->format() }} refunded.
                @endif
                @if ($refundRequest->decision_note)
                    <br>{{ $refundRequest->decision_note }}
                @endif
            </p>
            <a class="textlink" href="{{ route('customer.order.returns', ['id' => $order->id]) }}">View request &rarr;</a>
        </div>
    </div>
@endforeach
@if ($refundable)
    <div class="actionslist">
        <a class="btn ghost" href="{{ route('customer.order.returns', ['id' => $order->id]) }}">{{ $order->refundRequests->isEmpty() ? 'Return or refund' : 'Return or refund another product' }}</a>
    </div>
    <p class="hint">Open for {{ $refundWindowDays }} {{ Str::plural('day', $refundWindowDays) }} after delivery.</p>
@endif
