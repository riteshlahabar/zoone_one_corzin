{{-- The map panel of /places: our pins only. Expects: $pins, $centre, $what (for the label), $found, $locationLabel --}}
<aside class="map-panel" x-ref="map" wire:key="nearby-map">
    @if ($locationLabel !== null || $pins !== [])
        <div class="map-label">&#8982; Map <span>&bull; {{ $what.($found->reach === \App\Places\NearbyReach::Everywhere ? '' : ' near you') }}</span></div>
        <x-map.google style="height:100%" :pins="$pins" :centre="$centre" label="Map of places near you" />
    @else
        <div class="map-empty">
            <b>Your map appears here</b>
            Places with a map location are shown on it.
        </div>
    @endif
</aside>
