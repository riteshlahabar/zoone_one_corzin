{{--
    One saved petrol pump or trader the admin added, on Favourite Stores. It has no
    seller, so it is never "Verified". Expects: $row, $place (category, weeklyHours loaded)
--}}
@php
    $listed = $place->is_active && (bool) $place->category?->is_active;
    $url = route('customer.place.listed', ['id' => $place->id]);
    $photo = \App\Support\PlacePhotoUrl::isSafe($place->image_path) ? \App\Support\PlacePhotoUrl::smallOrPlaceholder($place->image_path) : null;
    $openNow = $listed ? $place->isOpenNow() : null;
@endphp
<article @class(['eg-card', 'card-opens' => $listed]) wire:key="fav-{{ $row->id }}">
    <div class="eg-photo">
        @if ($photo !== null)
            <img src="{{ $photo }}" alt="{{ $place->name }}" loading="lazy">
        @else
            <span class="eg-mono" aria-hidden="true">{{ mb_strtoupper(mb_substr($place->name, 0, 1)) }}</span>
        @endif
        <span class="eg-tag">{{ $listed ? 'LISTED PLACE' : 'NOT AVAILABLE' }}</span>
        <button type="button" class="eg-heart" aria-label="Remove favourite" wire:click="removePlace({{ (int) $place->id }})">&hearts;</button>
    </div>
    <div class="eg-info">
        <div class="eg-vendor">{{ $place->category?->name }}</div>
        <h3>
            @if ($listed)
                <a class="card-link" href="{{ $url }}">{{ $place->name }}</a>
            @else
                {{ $place->name }}
            @endif
        </h3>
        <div class="eg-meta">
            <span>&#8982; {{ $place->city }}</span>
            @if ($openNow !== null)
                <span>{{ $openNow ? 'Open now' : 'Closed now' }}</span>
            @endif
        </div>
        @if ($listed)
            <x-shop.directions class="eg-directions" :url="\App\Places\GoogleMapsLinks::directions($place->lat, $place->lng)" :name="$place->name" />
        @endif
        <div class="eg-actions">
            <button type="button" class="btn light" wire:click="removePlace({{ (int) $place->id }})">Remove</button>
            @if ($listed)
                <a class="btn primary" href="{{ $url }}" tabindex="-1">View</a>
            @endif
        </div>
    </div>
</article>
