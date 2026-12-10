{{--
    `/places/osm/{osmType}/{osmId}` — one public place from OpenStreetMap.

    The <main> of the design's place details page, without the photo
    gallery and reviews (OSM has neither). Reuses place.details-styles via
    #placeDetails. Every OSM string is untrusted: {{ }} only; the website
    link is http(s)-only (normalised in app/Places) and opens nofollow.

    Expects: $place (?OsmPlace), $error (?string)
--}}
<main id="placeDetails" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places') }}" wire:navigate>Nearby Places</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $place?->name ?? 'Place' }}</b>
    </div>

    @if ($place === null)
        <div class="osm-error" role="alert">
            <b>{{ $error }}</b>
            <button type="button" class="act primary" wire:click="$refresh">Try again</button>
        </div>
    @else
        @php($open = $place->isOpenNow())
        <div class="detail-layout">
            <div>
                <div class="title-row">
                    <div>
                        <span class="listed">&#8982; PUBLIC PLACE</span>
                        <h1>{{ $place->name }}</h1>
                        <span class="type">{{ $place->type->label() }}</span>
                    </div>
                </div>

                <div class="chips">
                    @if ($place->distanceLabel() !== null)
                        <span class="chip">&#8982; {{ $place->distanceLabel() }} away</span>
                    @endif
                    @if ($open === true)
                        <span class="chip open">&bull; Open now</span>
                    @elseif ($open === false)
                        <span class="chip">&bull; Closed now</span>
                    @endif
                </div>

                <div class="tab-body">
                    <ul class="info-list">
                        <li><span>Address</span><b>{{ $place->address ?? 'Not listed on OpenStreetMap' }}</b></li>
                        <li><span>Opening hours</span><b>{{ $place->openingHours ?? 'Not listed' }}</b></li>
                        @if ($place->phone !== null)
                            <li><span>Phone</span><b>{{ $place->phone }}</b></li>
                        @endif
                        @if ($place->website !== null)
                            <li><span>Website</span><b><a href="{{ $place->website }}" target="_blank"
                                rel="nofollow noopener noreferrer">{{ \Illuminate\Support\Str::limit($place->website, 60) }}</a></b></li>
                        @endif
                    </ul>
                    <p class="note">Details come from OpenStreetMap and may be out of date — check before you travel.
                        Data &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank"
                            rel="nofollow noopener noreferrer">OpenStreetMap contributors</a>.</p>
                </div>

                <div class="map-box">
                    <iframe title="Map of {{ $place->name }}" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" src="{{ $place->mapEmbedUrl() }}"></iframe>
                </div>
            </div>

            <aside class="action-card">
                <h3>Plan your visit</h3>
                @if ($open !== null)
                    <p class="status {{ $open ? 'open' : '' }}">{{ $open ? 'Open now' : 'Closed now' }}</p>
                @endif
                <a class="act primary" target="_blank" rel="nofollow noopener noreferrer"
                    href="{{ $place->directionsUrl() }}">Get Directions</a>
                @if ($place->telLink() !== null)
                    <a class="act" href="{{ $place->telLink() }}">Call this place</a>
                @endif
                <a class="act" href="{{ route('customer.places', ['type' => $place->type->value]) }}" wire:navigate>
                    More {{ strtolower($place->type->tabLabel()) }} nearby</a>
            </aside>
        </div>
    @endif
</main>

@push('styles')
    <style>
        #placeDetails .osm-error{display:grid;gap:14px;justify-items:center;padding:50px 20px;margin:20px 0;text-align:center;border:1px dashed var(--line);border-radius:var(--radius-md);background:var(--white);color:var(--navy)}
        #placeDetails .note a,#placeDetails .info-list a{color:var(--purple);font-weight:700;overflow-wrap:anywhere}
    </style>
@endpush
@include('customer::place.details-styles')
