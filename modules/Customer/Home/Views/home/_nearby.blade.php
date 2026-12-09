{{--
    The nearby explorer. The map is the free Google Maps embed (no API key),
    centred on the customer's chosen pincode. Each row swaps the map to that
    kind of place near them. With no location set, a row asks the browser for
    the customer's GPS location first (see chrome.js zoUseMyLocation).
--}}
@push('styles')
    <style>
        .nearby{background:var(--bg)}
        .neargrid{display:grid;grid-template-columns:1.05fr .95fr;gap:18px}
        .mapvisual{min-height:410px;border-radius:var(--radius);overflow:hidden;position:relative;background:var(--surface);box-shadow:var(--shadow-sm)}
        .map-reference iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
        .map-reference-label{position:absolute;z-index:2;top:15px;left:15px;background:var(--white);padding:10px 14px;border-radius:12px;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;gap:3px}
        .map-reference-label span{font-size:9px;letter-spacing:1px;color:var(--orange-ink);font-weight:800}
        .map-reference-label b{font-size:14px}
        .map-reference-note{position:absolute;z-index:2;bottom:0;left:0;right:0;padding:11px 14px;background:rgba(255,255,255,.94);font-size:11px;color:var(--muted)}
        .placelist{display:grid;gap:10px}
        .place{background:var(--white);border:1px solid var(--line);border-radius:17px;padding:16px;display:flex;align-items:center;gap:14px}
        .placeicon{width:49px;height:49px;border-radius:13px;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-size:23px;flex:none}
        .place h3{font-size:14px;margin:0 0 4px}
        .place p{font-size:12px;color:var(--muted);margin:0}
        .place.active{border-color:var(--purple);box-shadow:var(--shadow-sm)}
        .place button{margin-left:auto;border:0;background:none;padding:0;color:var(--purple);font-size:12px;font-weight:800;white-space:nowrap}
        @media(max-width:760px){
            .neargrid{grid-template-columns:1fr}
            .mapvisual{min-height:280px}
            .place{padding:12px}
            .place h3{font-size:13px}
            .place p{font-size:11px}
        }
    </style>
@endpush

@php
    $places = [
        ['icon' => '&#9981;', 'title' => 'Petrol Pumps', 'text' => 'Fuel stations and nearby facilities', 'query' => 'petrol pump'],
        ['icon' => '&#9961;', 'title' => 'Hospitals &amp; Clinics', 'text' => 'Healthcare facilities around you', 'query' => 'hospital'],
        ['icon' => '&#9971;', 'title' => 'Hotels &amp; Stays', 'text' => 'Accommodation and hospitality', 'query' => 'hotel'],
        ['icon' => '&#9962;', 'title' => 'Restaurants', 'text' => 'Food and dining around you', 'query' => 'restaurant'],
        ['icon' => '&#9889;', 'title' => 'Toll Plazas &amp; EV Charging', 'text' => 'Travel and route facilities', 'query' => 'EV charging station'],
    ];
    $near = $nearbyPoint === null ? null : $nearbyPoint['lat'].','.$nearbyPoint['lng'];
    $mapSrc = 'https://www.google.com/maps?q='.rawurlencode($near === null ? 'India' : 'places near '.$near).'&z='.($near === null ? 5 : 14).'&output=embed';
@endphp

<section class="nearby" id="nearby" data-near="{{ $near }}">
    <div class="wrap">
        <div class="sectionhead">
            <div>
                <div class="kicker">EXPLORE YOUR SURROUNDINGS</div>
                <h2>Useful places, just around the corner</h2>
                <p>Find essential places around your current or selected location.</p>
            </div>
        </div>

        <div class="neargrid">
            <div class="mapvisual map-reference">
                <div class="map-reference-label">
                    <span>{{ $near === null ? 'SET YOUR LOCATION' : 'NEAR YOU' }}</span>
                    <b id="nearbyTitle">{{ $nearbyPoint['label'] ?? 'Nearby places' }}</b>
                </div>
                <iframe id="nearbyMap" title="Map of places near you" src="{{ $mapSrc }}"
                    loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                <div class="map-reference-note">
                    @if ($near === null)
                        Tap a row to share your location, or choose a pincode in the header.
                    @else
                        Showing places around {{ $nearbyPoint['label'] }} &middot; tap a row to filter the map
                    @endif
                </div>
            </div>

            <div class="placelist">
                @foreach ($places as $place)
                    <div class="place">
                        <span class="placeicon" aria-hidden="true">{!! $place['icon'] !!}</span>
                        <div>
                            <h3>{!! $place['title'] !!}</h3>
                            <p>{{ $place['text'] }}</p>
                        </div>
                        <button type="button" data-place-query="{{ $place['query'] }}" data-place-title="{!! $place['title'] !!}"
                            onclick="exploreNearby(this)">Explore &rarr;</button>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

@push('scripts')
    <script>
        window.exploreNearby = function (button) {
            var near = document.getElementById('nearby').dataset.near;

            if (!near) {
                window.zoUseMyLocation(button);
                return;
            }

            var query = button.dataset.placeQuery + ' near ' + near;
            document.getElementById('nearbyMap').src = 'https://www.google.com/maps?q='
                + encodeURIComponent(query) + '&z=14&output=embed';
            document.getElementById('nearbyTitle').textContent = button.dataset.placeTitle + ' near you';
            document.querySelectorAll('.place').forEach(function (row) { row.classList.remove('active'); });
            button.closest('.place').classList.add('active');
        };
    </script>
@endpush
