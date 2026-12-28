{{--
    The nearby explorer. The map shows only our own places and stores around the
    customer, or all without a location (Storefront::nearbyMap).
    Each row is a category with a place or store; its Explore opens
    /places?type=<slug>. Without any, the rows open All and the stores.
--}}
@push('styles')
    <style>
        .nearby{background:var(--bg)}
        .neargrid{display:grid;grid-template-columns:1.05fr .95fr;gap:18px}
        .mapvisual{min-height:410px;border-radius:var(--radius);overflow:hidden;position:relative;background:var(--surface);box-shadow:var(--shadow-sm)}
        .map-reference [data-zo-map]{position:absolute;inset:0}
        .map-reference-label{position:absolute;z-index:2;top:15px;left:15px;background:var(--white);padding:10px 14px;border-radius:12px;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;gap:3px}
        .map-reference-label span{font-size:9px;letter-spacing:1px;color:var(--orange-ink);font-weight:800}
        .map-reference-label b{font-size:14px}
        .map-reference-note{position:absolute;z-index:2;bottom:0;left:0;right:0;padding:11px 14px;background:rgba(255,255,255,.94);font-size:11px;color:var(--muted)}
        .map-reference-note a{color:var(--purple);font-weight:800}
        .placelist{display:grid;gap:10px}
        .place{background:var(--white);border:1px solid var(--line);border-radius:17px;padding:16px;display:flex;align-items:center;gap:14px}
        .placeicon{width:49px;height:49px;border-radius:13px;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-size:23px;flex:none;overflow:hidden}
        .placeicon img{width:100%;height:100%;object-fit:cover}
        .place h3{font-size:14px;margin:0 0 4px}
        .place p{font-size:12px;color:var(--muted);margin:0}
        .place.active{border-color:var(--purple);box-shadow:var(--shadow-sm)}
        .place .explore{margin-left:auto;border:0;background:none;padding:0;color:var(--purple);font-size:12px;font-weight:800;white-space:nowrap}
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
        ['image' => null, 'title' => 'All nearby places', 'text' => 'Everything listed around you', 'type' => 'all'],
        ['image' => null, 'title' => \App\Support\BusinessName::current().' stores', 'text' => 'Approved local stores around you', 'type' => 'stores'],
    ];

    if (count($nearbyMap['categories']) > 0) {
        $places = [];

        foreach ($nearbyMap['categories'] as $category) {
            $places[] = [
                'image' => \App\Support\CategoryImageUrl::small($category->image_path),
                'title' => $category->name,
                'text' => 'See its places and stores',
                'type' => $category->slug,
            ];
        }
    }
@endphp

<section class="nearby" id="nearby">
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
                    <span>{{ $locationLabel === null ? 'SET YOUR LOCATION' : 'NEAR YOU' }}</span>
                    <b>{{ $nearbyMap['label'] ?? 'Nearby places' }}</b>
                </div>
                <x-map.google :pins="$nearbyMap['pins']" :centre="$nearbyMap['centre']" label="Map of places near you" />
                <div class="map-reference-note">
                    @if ($locationLabel === null)
                        Explore any row now, or set your location in the header to see the nearest first.
                    @elseif ($nearbyMap['note'] !== null)
                        {{ $nearbyMap['note']->title }}
                        {{-- The distance is chosen on /places; a pincode without a map location has no centre and no distance. --}}
                        @if ($nearbyMap['centre'] !== null)
                            <a href="{{ route('customer.places') }}" wire:navigate>{{ $nearbyMap['note']->hint }}</a>
                        @else
                            {{ $nearbyMap['note']->hint }}
                        @endif
                    @elseif ($nearbyMap['pins'] === [])
                        No places on the map yet.
                    @else
                        {{ count($nearbyMap['pins']) }} {{ \Illuminate\Support\Str::plural('place', count($nearbyMap['pins'])) }} around {{ $nearbyMap['around'] }}
                    @endif
                </div>
            </div>

            <div class="placelist">
                @foreach ($places as $place)
                    <div class="place">
                        <span class="placeicon" aria-hidden="true">@if ($place['image'])<img src="{{ $place['image'] }}" alt="" loading="lazy">@else&#10022;@endif</span>
                        <div>
                            <h3>{{ $place['title'] }}</h3>
                            <p>{{ $place['text'] }}</p>
                        </div>
                        <a class="explore" href="{{ route('customer.places', ['type' => $place['type']]) }}"
                            wire:navigate>Explore &rarr;</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<x-map.scripts />
