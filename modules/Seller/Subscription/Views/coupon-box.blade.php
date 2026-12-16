{{--
    The plan coupon box and the price before paying.

    $selectedPlan — App\Models\SubscriptionPlan
    $coupon       — ?App\SubscriptionCoupon\SubscriptionCouponQuote, priced this render
    $due          — App\Support\Money, what is left to pay

    A plan's price is final: ZooneOne adds no GST to it, so there is no tax line.
--}}
<div class="zo-plan-pay mb-3">
    <div data-crud-field="couponCode">
        @if ($coupon !== null)
            <div class="zo-coupon-on" data-plan-coupon-applied>
                <div>
                    <p class="mb-0 f-w-600"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ $coupon->coupon->code }} applied</p>
                    <p class="mb-0 f-12 f-light">{{ $coupon->coupon->title }} · for this payment only</p>
                </div>
                <button type="button" class="btn btn-outline-danger btn-sm" wire:click="removeCoupon" wire:loading.attr="disabled">Remove</button>
            </div>
        @else
            <label class="form-label" for="couponCode">Coupon code</label>
            <div class="d-flex gap-2">
                <input id="couponCode" type="text" maxlength="20" autocomplete="off" autocapitalize="characters"
                    class="form-control zo-coupon-code @error('couponCode') is-invalid @enderror"
                    wire:model="couponCode" wire:keydown.enter.prevent="applyCoupon" placeholder="Optional">
                <button type="button" class="btn btn-outline-primary" wire:click="applyCoupon" wire:loading.attr="disabled">Apply</button>
            </div>
        @endif
        @error('couponCode')
            <div class="invalid-feedback d-block" data-crud-error>{{ $message }}</div>
        @enderror
    </div>

    <dl class="zo-plan-sum mt-3 mb-0" data-plan-sum>
        <div><dt>{{ $selectedPlan->name }} plan, {{ $selectedPlan->duration_label }}</dt><dd>{{ $selectedPlan->price()->format() }}</dd></div>
        @if ($coupon !== null)
            <div class="is-off"><dt>Coupon discount</dt><dd>−{{ $coupon->discount->format() }}</dd></div>
        @endif
        <div class="is-total"><dt>Total to pay</dt><dd>{{ $due->format() }}</dd></div>
    </dl>
    @if ($coupon?->trimmed)
        <p class="mb-0 mt-2 f-12 f-light">The smallest payment possible is ₹1.00, so the coupon takes off {{ $coupon->discount->format() }}.</p>
    @endif
</div>
<style>
    .zo-plan-pay{border:1px solid rgba(115,102,255,.25);border-radius:12px;padding:16px;max-width:520px}
    .zo-coupon-code:not(:placeholder-shown){text-transform:uppercase}
    .zo-coupon-on{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .zo-coupon-on i{color:#54ba4a}
    .zo-plan-sum > div{display:flex;justify-content:space-between;gap:16px;padding:6px 0}
    .zo-plan-sum dt{font-weight:400}
    .zo-plan-sum dd{margin:0;font-weight:600;white-space:nowrap}
    .zo-plan-sum .is-total{border-top:1px solid rgba(115,102,255,.25);margin-top:4px;padding-top:10px}
    .zo-plan-sum .is-total :is(dt,dd){font-size:16px;font-weight:700}
</style>
