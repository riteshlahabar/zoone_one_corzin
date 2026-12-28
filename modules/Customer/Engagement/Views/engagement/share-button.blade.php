{{--
    The share icon of one product, service or food item: on its card, beside
    the wishlist heart, and on its details page. Everybody sees it, guests too.

    Expects: $name and $url, the item's own page (Item::publicUrl()).
    Optional: $shareClass. The default sits in the corner of a card's photo,
    left of the heart, or in the corner itself when there is no heart; the
    card must be position:relative and the button OUTSIDE its link. Include it
    after the heart. A details page passes its own button classes.

    zooneone-share.js opens the phone's share menu, or copies the link on a
    computer.
--}}
<button type="button" class="{{ $shareClass ?? 'card-share' }}"
    data-share-url="{{ $url }}" data-share-name="{{ $name }}"
    aria-label="Share {{ $name }}" title="Share">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <circle cx="18" cy="5" r="3" /><circle cx="6" cy="12" r="3" /><circle cx="18" cy="19" r="3" />
        <path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4" />
    </svg>
</button>
