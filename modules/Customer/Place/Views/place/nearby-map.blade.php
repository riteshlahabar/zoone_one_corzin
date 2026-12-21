{{-- The map panel of /places: our pins only. Expects: $pins, $centre, $what (for the label), $locationLabel --}}
<aside class="map-panel" x-ref="map" wire:key="nearby-map">
    @if ($locationLabel !== null || $pins !== [])
        <div class="map-label">&#8982; Map <span>&bull; {{ $what }} near you</span></div>
        <x-map.google style="height:100%" :pins="$pins" :centre="$centre" label="Map of places near you" />
    @else
        <div class="map-empty">
            <b>Your map appears here</b>
            Use your current location or choose a pincode above.
        </div>
    @endif
</aside>
