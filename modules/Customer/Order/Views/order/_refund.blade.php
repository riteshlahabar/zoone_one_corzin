{{-- Return / refund on a delivered order, inside "Order support": the raised request's status, or the link to the Returns & Refunds page. --}}
@if ($refundRequest)
    <div class="detailrow">
        <div class="ico" aria-hidden="true">&#8634;</div>
        <div>
            <b>Request #{{ $refundRequest->id }}: {{ $refundRequest->status->label() }}</b>
            <p>
                {{ $refundRequest->request_type->label() }} &middot; {{ $refundRequest->reason->label() }},
                raised {{ \App\Support\IstDate::dateTime($refundRequest->created_at) }} IST.
                @if ($refundRequest->approvedAmount())
                    {{ $refundRequest->approvedAmount()->format() }} refunded for {{ $order->refundGiven()?->products() }}.
                @endif
                @if ($refundRequest->decision_note)
                    <br>{{ $refundRequest->decision_note }}
                @endif
            </p>
            <a class="textlink" href="{{ route('customer.order.returns', ['id' => $order->id]) }}">View request &rarr;</a>
        </div>
    </div>
@elseif ($refundable)
    <div class="actionslist">
        <a class="btn ghost" href="{{ route('customer.order.returns', ['id' => $order->id]) }}">Return or refund</a>
    </div>
    <p class="hint">Open for {{ $refundWindowDays }} {{ Str::plural('day', $refundWindowDays) }} after delivery.</p>
@endif
