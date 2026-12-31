{{--
    Coupon box on the booking review of a service or a hotel stay — same
    pattern as the cart's per-store box. Expects: $coupon
    (?App\Coupon\CouponQuote), $offers (provider's live service coupons).
--}}
<div class="bkcoupon">
    @if ($coupon !== null)
        <div @class(['bkapplied', 'bad' => !$coupon->applies()])>
            <span>
                <b>{{ $coupon->coupon->code }}</b> &middot; {{ $coupon->coupon->title }}
                <em>{{ $coupon->applies() ? 'You save '.$coupon->discount->format() : $coupon->problem }}</em>
            </span>
            <button type="button" class="bklink" wire:click="removeCoupon">Remove</button>
        </div>
    @else
        <div data-field="couponCode">
            <label for="booking-coupon">Coupon code</label>
            <div class="bkinput">
                <input id="booking-coupon" type="text" maxlength="20" autocomplete="off" placeholder="Enter coupon code"
                    wire:model="couponCode" wire:keydown.enter.prevent="applyCoupon">
                <button type="button" wire:click="applyCoupon">Apply</button>
            </div>
            @error('couponCode') <span class="field-error">{{ $message }}</span> @enderror
        </div>
        @if ($offers->isNotEmpty())
            <div class="bkoffers">
                <b>Available offers</b>
                @foreach ($offers as $offer)
                    <div class="bkoffer" wire:key="bk-offer-{{ $offer->id }}">
                        <span>
                            <b>{{ $offer->code }}</b> &middot; {{ $offer->offerLabel() }}
                            <small>{{ $offer->title }}
                                @if ($offer->min_order_paise > 0) &middot; min {{ $offer->minOrder()->format() }} @endif
                                @if ($offer->first_order_only) &middot; first booking only @endif
                            </small>
                        </span>
                        <button type="button" wire:click="applyOffer(@js($offer->code))">Apply</button>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>

@push('styles')
    <style>
        @include('customer::service.css.booking-coupon')
    </style>
@endpush
