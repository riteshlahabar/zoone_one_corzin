{{--
    One store's coupon box, from the cart design's `.coupon` / `.couponmsg`
    block — moved from the summary into each basket, because a coupon belongs
    to one store and one order.

    $cart   — App\Models\Cart
    $coupon — ?App\Coupon\CouponQuote (the applied coupon, priced this render)
    $offers — the store's coupons valid right now
--}}
@php($field = 'couponCodes.' . $cart->id)
<div class="couponbox">
    @if ($coupon !== null)
        <div @class(['couponapplied', 'bad' => !$coupon->applies()])>
            <span>
                <b>{{ $coupon->coupon->code }}</b> &middot; {{ $coupon->coupon->title }}
                @if ($coupon->applies())
                    <em class="good">You save {{ $coupon->discount->format() }}</em>
                @else
                    <em class="bad">{{ $coupon->problem }}</em>
                @endif
            </span>
            <button type="button" class="actionlink" wire:click="removeCoupon({{ $cart->id }})">Remove</button>
        </div>
    @else
        <div class="field couponfield" data-field="{{ $field }}">
            <label for="coupon-{{ $cart->id }}">Coupon code</label>
            <div class="coupon">
                <input id="coupon-{{ $cart->id }}" type="text" maxlength="20" autocomplete="off"
                    placeholder="Enter coupon code" wire:model="{{ $field }}"
                    wire:keydown.enter.prevent="applyCoupon({{ $cart->id }})">
                <button type="button" wire:click="applyCoupon({{ $cart->id }})">Apply</button>
            </div>
            @error($field)
                <span class="field-error couponmsg bad">{{ $message }}</span>
            @enderror
        </div>

        @if ($offers->isNotEmpty())
            <div class="offers">
                <div class="offershead">Available offers</div>
                @foreach ($offers as $offer)
                    <div class="offer" wire:key="offer-{{ $cart->id }}-{{ $offer->id }}">
                        <span>
                            <b>{{ $offer->code }}</b> &middot; {{ $offer->offerLabel() }}
                            <small>
                                {{ $offer->title }}
                                @if ($offer->min_order_paise > 0) &middot; min {{ $offer->minOrder()->format() }} @endif
                                @if ($offer->first_order_only) &middot; first order only @endif
                                &middot; till {{ \App\Support\IstDate::dateTime($offer->ends_at) }}
                            </small>
                        </span>
                        <button type="button" wire:click="applyOffer({{ $cart->id }}, @js($offer->code))">Apply</button>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
