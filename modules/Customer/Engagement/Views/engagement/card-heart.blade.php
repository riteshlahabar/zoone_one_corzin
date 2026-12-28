{{--
    The wishlist heart on a product, food or service card's photo. Expects:
    $itemId. Optional: $heartClass, added for a place that is not a photo.
    The card itself must be position:relative and the heart must sit OUTSIDE
    the card's link, so a tap never opens the product. Saved state comes from
    Engagement\Support\CardHearts (one query per page); zooneone-card-heart.js
    sends the tap to customer.wishlist.heart.
--}}
@php($hearts = app(\Modules\Customer\Engagement\Support\CardHearts::class))
@if ($hearts->shown())
    @php($isSaved = $hearts->isSaved((int) $itemId))
    <button type="button" @class(['card-heart', $heartClass ?? '', 'is-saved' => $isSaved])
        data-wishlist-heart="{{ route('customer.wishlist.heart', ['id' => (int) $itemId]) }}"
        data-item="{{ (int) $itemId }}"
        aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
        aria-label="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}"
        title="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="M12 20.5 4.6 13a4.9 4.9 0 0 1 0-6.9 4.8 4.8 0 0 1 6.8 0l.6.6.6-.6a4.8 4.8 0 0 1 6.8 0 4.9 4.9 0 0 1 0 6.9z" />
        </svg>
    </button>
@endif
