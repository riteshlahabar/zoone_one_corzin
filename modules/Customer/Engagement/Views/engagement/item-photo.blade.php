{{-- An item's photo, or a monogram tile when it has none. Same rule as the
     item page: a stored image_path reaches <img src> only through
     ItemPhotoUrl (http(s) or our own upload), so it can never become a
     javascript: or data: URI.
     Expects: $item, and $url, the page it opens (null for one that opens none;
     the item's name beside it is the same link, so this one is for a tap) --}}
@php($photo = \App\Support\ItemPhotoUrl::small($item?->image_path))
@if ($url !== null)
    <a class="eg-photolink" href="{{ $url }}" tabindex="-1" aria-hidden="true">
@endif
@if ($photo !== null)
    <img src="{{ $photo }}" alt="{{ $item->name }}" loading="lazy">
@else
    <span class="eg-mono" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) ($item?->name ?? '?'), 0, 1)) }}</span>
@endif
@if ($url !== null)
    </a>
@endif
