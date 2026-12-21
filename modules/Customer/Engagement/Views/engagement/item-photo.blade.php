{{-- An item's photo, or a monogram tile when it has none. Same rule as the
     item page: a stored image_path reaches <img src> only through
     ItemPhotoUrl (http(s) or our own upload), so it can never become a
     javascript: or data: URI.
     Expects: $item --}}
@php($url = \App\Support\ItemPhotoUrl::small($item?->image_path))
@if ($url !== null)
    <img src="{{ $url }}" alt="{{ $item->name }}" loading="lazy">
@else
    <span class="eg-mono" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) ($item?->name ?? '?'), 0, 1)) }}</span>
@endif
