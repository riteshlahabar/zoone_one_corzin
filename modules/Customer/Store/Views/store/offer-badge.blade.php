{{-- The store's best live offer on its card, e.g. "50% OFF". Expects: $offer (?Coupon) --}}
@if ($offer !== null)
    <span class="offer-badge">{{ \Modules\Customer\Offer\Support\OfferPresenter::badge($offer) }}</span>
@endif
