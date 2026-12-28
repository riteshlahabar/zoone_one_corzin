{{--
    One card of the All and category tabs, in the design's .place layout. The
    open badge shows only when the hours are known, the distance only when measured.

    Expects: $entry (App\Places\NearbyEntry); $measured on a list with distances,
    where a card without one says so
--}}
<article class="public-place" wire:key="{{ $entry->key() }}">
    <img class="public-photo" src="{{ $entry->imageUrl }}" alt="{{ $entry->name }}" loading="lazy">
    <div class="place-info">
        <div class="place-top">
            <h3>{{ $entry->name }}</h3>
            @if ($entry->openNow === true)
                <span class="open">OPEN NOW</span>
            @elseif ($entry->openNow === false)
                <span class="closed">CLOSED</span>
            @endif
        </div>
        <div class="place-type">{{ $entry->categoryLabel }}</div>
        <div class="place-meta">
            @if ($entry->distanceLabel() !== null)
                <span>{{ $entry->distanceLabel() }} away &bull;</span>
            @elseif ($measured ?? false)
                <span>Distance not known &bull;</span>
            @endif
            <span>{{ $entry->city }} {{ $entry->pincode }}</span>
            @if ($entry->isStore)
                <span>&bull; {{ \App\Support\BusinessName::current() }} store</span>
            @endif
        </div>
        <div class="place-actions">
            <x-shop.directions class="directions" :url="$entry->directionsUrl" :name="$entry->name" />
            <a href="{{ \Modules\Customer\Place\Support\PlacePins::url($entry) }}" wire:navigate>View details</a>
        </div>
    </div>
</article>
