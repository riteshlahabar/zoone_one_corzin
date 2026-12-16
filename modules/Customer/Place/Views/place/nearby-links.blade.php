{{--
    What the place-type tabs show when there is no list: no key, no answer, or
    the quota is used up. Keyless Google Maps links around the customer's
    point, one per type, and nothing invented.

    Expects: $unavailable (PlacesUnavailable), $placeType (?PlaceType),
    $point (array), $tabs (list<PlaceType>)
--}}
<div class="links-head" @if ($unavailable->canRetry) role="alert" @endif>
    <b>{{ $unavailable->getMessage() }}</b>
    Pick a type to open it around {{ $point['label'] }}.
    @if ($unavailable->canRetry)
        <div><button type="button" class="loc-btn" wire:click="$refresh" wire:loading.attr="disabled">Try again</button></div>
    @endif
</div>
<div class="place-list">
    @foreach ($placeType === null ? $tabs : [$placeType] as $linkType)
        <article class="public-place" wire:key="link-{{ $linkType->value }}">
            <div class="public-icon" aria-hidden="true">{!! $linkType->icon() !!}</div>
            <div class="place-info">
                <div class="place-top"><h3>{{ $linkType->tabLabel() }}</h3></div>
                <div class="place-type">Near {{ $point['label'] }}</div>
                <div class="place-actions">
                    <a class="directions" target="_blank" rel="nofollow noopener noreferrer"
                        href="{{ \App\Places\GoogleMapsLinks::search($linkType->tabLabel(), $point['lat'], $point['lng']) }}">Open in <span translate="no">Google Maps</span> &#8599;</a>
                    @if ($placeType === null)
                        <button type="button" wire:click="selectType('{{ $linkType->value }}')">Show on this page's map</button>
                    @endif
                </div>
            </div>
        </article>
    @endforeach
</div>
