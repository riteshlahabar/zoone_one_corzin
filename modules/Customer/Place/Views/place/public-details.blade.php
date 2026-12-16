{{--
    `/places/public/{placeId}` — one public place from Google.

    The <main> of the design's place details page, without the photo gallery
    and reviews (not requested from Google). Reuses place.details-styles via
    #placeDetails. Every string from outside is untrusted: {{ }} only; the
    website link is http(s)-only (checked in app/Places) and opens nofollow.

    Expects: $place (?PublicPlace), $unavailable (?PlacesUnavailable), $placeId
--}}
<main id="placeDetails" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places') }}" wire:navigate>Nearby Places</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $place?->name ?? 'Place' }}</b>
    </div>

    @if ($place === null)
        <div class="place-fallback">
            <b>{{ $unavailable->canRetry ? "Couldn't load this place right now." : 'See this place on Google Maps' }}</b>
            <a class="act primary" target="_blank" rel="nofollow noopener noreferrer"
                href="{{ \App\Places\GoogleMapsLinks::place($placeId, 'Place') }}">Open in <span translate="no">Google Maps</span></a>
            @if ($unavailable->canRetry)
                <button type="button" class="act" wire:click="$refresh">Try again</button>
            @endif
            <a class="act" href="{{ route('customer.places') }}" wire:navigate>All nearby places</a>
        </div>
    @else
        @php($open = $place->openNow)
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
                        <li><span>Address</span><b>{{ $place->address ?? 'Not listed' }}</b></li>
                        <li><span>Opening hours</span>
                            <b>
                                @forelse ($place->openingHours as $line)
                                    <span class="hours-line">{{ $line }}</span>
                                @empty
                                    Not listed
                                @endforelse
                            </b>
                        </li>
                        @if ($place->phone !== null)
                            <li><span>Phone</span><b>{{ $place->phone }}</b></li>
                        @endif
                        @if ($place->website !== null)
                            <li><span>Website</span><b><a href="{{ $place->website }}" target="_blank"
                                rel="nofollow noopener noreferrer">{{ \Illuminate\Support\Str::limit($place->website, 60) }}</a></b></li>
                        @endif
                    </ul>
                    @include('customer::place.google-credit', ['credits' => $place->attributions])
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
                <a class="act" target="_blank" rel="nofollow noopener noreferrer"
                    href="{{ $place->googleMapsUrl() }}">Open in <span translate="no">Google Maps</span></a>
                @if ($place->telLink() !== null)
                    <a class="act" href="{{ $place->telLink() }}">Call this place</a>
                @endif
                <a class="act" href="{{ route('customer.places', ['type' => $place->type->value]) }}" wire:navigate>
                    More {{ \App\Support\FieldLabel::midSentence($place->type->tabLabel()) }} nearby</a>
            </aside>
        </div>
    @endif
</main>

@push('styles')
    <style>
        #placeDetails .place-fallback{display:grid;gap:14px;justify-items:center;padding:50px 20px;margin:20px 0;text-align:center;border:1px dashed var(--line);border-radius:var(--radius-md);background:var(--white);color:var(--navy)}
        #placeDetails .place-fallback .act{max-width:320px;margin-top:0}
        #placeDetails .info-list .hours-line{display:block;color:inherit}
        #placeDetails .info-list a{color:var(--purple);font-weight:700;overflow-wrap:anywhere}
    </style>
@endpush
@include('customer::place.details-styles')
