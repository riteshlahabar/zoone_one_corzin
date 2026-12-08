{{-- An item's photo, or a monogram tile when it has none. Same rule as the
     item page: a stored image_path reaches <img src> only when it is an
     http(s) URL, so it can never become a javascript: or data: URI.
     Expects: $item --}}
@php($path = $item?->image_path)
@if (is_string($path) && preg_match('#^https?://#i', $path) === 1)
    <img src="{{ $path }}" alt="{{ $item->name }}" loading="lazy">
@else
    <span class="eg-mono" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) ($item?->name ?? '?'), 0, 1)) }}</span>
@endif
