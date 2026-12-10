{{--
    One OpenStreetMap place card, in the design's .place layout. OSM has no
    photos, so the image slot shows the type icon. No rating: OSM has none.

    Expects: $osm (App\Places\OsmPlace)
--}}
@php($open = $osm->isOpenNow())
<article class="osm-place" wire:key="osm-{{ $osm->osmType }}-{{ $osm->osmId }}">
    <div class="osm-icon" aria-hidden="true">{!! $osm->type->icon() !!}</div>
    <div class="place-info">
        <div class="place-top">
            <h3>{{ $osm->name }}</h3>
            @if ($open === true)
                <span class="open">{{ $osm->openingHours === '24/7' ? 'OPEN 24 HOURS' : 'OPEN NOW' }}</span>
            @elseif ($open === false)
                <span class="closed">CLOSED</span>
            @endif
        </div>
        <div class="place-type">{{ $osm->type->label() }}</div>
        <div class="place-meta">
            @if ($osm->distanceLabel() !== null)
                <span>{{ $osm->distanceLabel() }} away</span>
            @endif
            @if ($osm->address !== null)
                <span>&bull; {{ $osm->address }}</span>
            @endif
        </div>
        <div class="place-actions">
            <a class="directions" target="_blank" rel="nofollow noopener noreferrer"
                href="{{ $osm->directionsUrl() }}">Directions &#8599;</a>
            <a href="{{ route('customer.place.osm', ['osmType' => $osm->osmType, 'osmId' => $osm->osmId]) }}"
                wire:navigate>View details</a>
        </div>
    </div>
</article>
