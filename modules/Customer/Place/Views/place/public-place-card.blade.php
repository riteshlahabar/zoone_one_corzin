{{--
    One public place card, in the design's .place layout. We ask Google for no
    photos or ratings (they cost more), so the image slot shows the type icon.
    The open badge appears only when the visitor asked for "Open now".

    Expects: $place (App\Places\PublicPlace); sits inside the list's x-data.
--}}
<article class="public-place" wire:key="public-{{ $place->id }}" data-name="{{ $place->name }}"
    x-show="matches($el.dataset.name)">
    <div class="public-icon" aria-hidden="true">{!! $place->type->icon() !!}</div>
    <div class="place-info">
        <div class="place-top">
            <h3>{{ $place->name }}</h3>
            @if ($place->openNow === true)
                <span class="open">OPEN NOW</span>
            @elseif ($place->openNow === false)
                <span class="closed">CLOSED</span>
            @endif
        </div>
        <div class="place-type">{{ $place->type->label() }}</div>
        <div class="place-meta">
            @if ($place->distanceLabel() !== null)
                <span>{{ $place->distanceLabel() }} away</span>
            @endif
            @if ($place->address !== null)
                <span>&bull; {{ $place->address }}</span>
            @endif
        </div>
        <div class="place-actions">
            <a class="directions" target="_blank" rel="nofollow noopener noreferrer"
                href="{{ $place->directionsUrl() }}">Directions &#8599;</a>
            <a href="{{ route('customer.place.public', ['placeId' => $place->id]) }}" rel="nofollow"
                wire:navigate>View details</a>
        </div>
    </div>
</article>
