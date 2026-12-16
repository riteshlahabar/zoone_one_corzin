{{-- The request already raised on this order: id, status and what it covers. Expects: $order, $refundRequest --}}
<h2>Request #{{ $refundRequest->id }} &middot; {{ $refundRequest->status->label() }}</h2>
<p class="sub">
    {{ $refundRequest->request_type->label() }} &middot; {{ $refundRequest->reason->label() }}
    &middot; raised {{ \App\Support\IstDate::dateTime($refundRequest->created_at) }} IST
</p>

@include('customer::order._returns-orderhead')

@foreach ($refundRequest->lines as $requestLine)
    <div class="item">
        @include('customer::order._thumb', ['photo' => \App\Support\ItemPhotoUrl::forItem($requestLine->orderLine?->item), 'name' => (string) $requestLine->orderLine?->item_name])
        <div>
            <div class="itemname">{{ $requestLine->orderLine?->item_name }}</div>
            <div class="meta">Qty {{ $requestLine->qty }} of {{ $requestLine->orderLine?->quantity }}</div>
        </div>
        <div class="price">{{ $requestLine->amount() }}</div>
    </div>
@endforeach

@if ($refundRequest->note)
    <p class="support" style="white-space:pre-line">{{ $refundRequest->note }}</p>
@endif

@if ($refundRequest->approvedAmount())
    <div class="policy">
        <strong>{{ $refundRequest->approvedAmount()->format() }} refunded</strong>
        @if ($order->partRefund()) <p>For the products above. The rest of your order is not affected.</p> @endif
    </div>
@endif
@if ($refundRequest->decision_note)
    <div class="policy">
        <strong>Decision &middot; {{ \App\Support\IstDate::dateTime($refundRequest->decided_at) }} IST</strong>
        <p>{{ $refundRequest->decision_note }}</p>
    </div>
@endif

<div class="actions">
    <a class="secondary" href="{{ route('customer.order', ['id' => $order->id]) }}">Back to order</a>
</div>
