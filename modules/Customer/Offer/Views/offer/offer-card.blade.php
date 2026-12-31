{{--
    One offer card — the design's <article class="deal">. The fake price /
    old-price pair is replaced by the coupon's minimum order and its maximum
    saving: a coupon has no product price.

    The title's link covers the whole card. View offer lies above it and is
    out of the tab order, so the keyboard stops once per card.

    Expects: $offer (Coupon with seller.category), $distance (?string)
--}}
@php($P = \Modules\Customer\Offer\Support\OfferPresenter::class)
<article class="deal">
    <div class="deal-img">
        <img src="{{ $P::cardImage($offer) }}" alt="{{ $offer->title }} — {{ $offer->seller->store_name }}" loading="lazy">
        <span class="discount">{{ $P::badge($offer) }}</span>
    </div>
    <div class="deal-body">
        <div class="deal-type">{{ $offer->seller->category?->name }}</div>
        <h3><a class="deal-link" href="{{ route('customer.offer', $offer->id) }}" wire:navigate>{{ $offer->title }}</a></h3>
        <div class="deal-desc">{{ $P::summary($offer) }} {{ $P::appliesTo($offer) }}.</div>
        <div class="merchant">
            @if ($offer->seller->logoUrl())
                <img src="{{ $offer->seller->smallLogoUrl() }}" alt="" loading="lazy">
            @else
                <span class="initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($offer->seller->store_name, 0, 1)) }}</span>
            @endif
            {{ $offer->seller->store_name }}@if ($distance !== null) &middot; {{ $distance }}@endif
        </div>
        <div class="deal-bottom">
            <div class="terms-line">
                <span>Min {{ $P::orderWord($offer) }} <b>{{ $P::minOrder($offer) }}</b></span>
                @if ($P::maxSaving($offer) !== null)
                    <span>Save up to <b>{{ $P::maxSaving($offer) }}</b></span>
                @endif
            </div>
            <a class="claim" href="{{ route('customer.offer', $offer->id) }}" wire:navigate
                tabindex="-1" aria-label="View offer: {{ $offer->title }}">View offer &#8599;</a>
        </div>
        <div class="expiry">Valid until <b>{{ $P::validUntil($offer) }}</b></div>
    </div>
</article>
