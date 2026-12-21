{{-- A .thumb tile: the photo, or the first letter when there is none.
     Expects: $photo (a safe URL from ItemPhotoUrl / Seller::smallLogoUrl(), or null), $name --}}
@if ($photo !== null)
    <img class="thumb" src="{{ $photo }}" alt="{{ $name }}" loading="lazy" width="65" height="65" style="object-fit:cover">
@else
    <div class="thumb" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $name, 0, 1)) }}</div>
@endif
