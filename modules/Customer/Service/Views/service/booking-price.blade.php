{{-- Payment summary panel. Expects: $booking --}}
<div class="panel">
    <div class="panel-head"><div><h2>Payment summary</h2><p class="sub">Amount for this booking</p></div></div>
    <div class="price-row"><span>{{ $booking->package_name }}</span><b>{{ $booking->price()->format() }}</b></div>
    @unless ($booking->visitFee()->isZero())
        <div class="price-row"><span>Visit fee</span><b>{{ $booking->visitFee()->format() }}</b></div>
    @endunless
    @unless ($booking->discount()->isZero())
        <div class="price-row"><span>Coupon {{ $booking->coupon_code }}</span><b>&minus; {{ $booking->discount()->format() }}</b></div>
    @endunless
    <div class="rule"></div>
    <div class="total"><span>Total amount</span><strong>{{ $booking->total()->format() }}</strong></div>
    <div class="price-row" style="margin-top:14px"><span>Payment method</span><b>Pay after service</b></div>
    <div class="price-row"><span>Payment status</span><b>{{ $booking->status === \App\Enums\BookingStatus::Completed ? 'Pay the provider' : 'Nothing charged' }}</b></div>
</div>
