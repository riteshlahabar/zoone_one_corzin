{{--
    Top-rated stores: published average at or above the admin minimum (default
    4.0) over at least the admin minimum count of reviews (default 3), chosen
    by TopRatedStoreRepository. When none qualify yet, the plain store list is
    shown under the old heading and no rating is claimed.
    Store artwork is the neutral placeholder: `sellers` has no image column.
--}}
@push('styles')
    <style>
        .storegrid-modern{display:grid;grid-template-columns:repeat(4,1fr);gap:17px}
        .store-modern{position:relative;border:1px solid var(--line);border-radius:21px;overflow:hidden;background:var(--white);box-shadow:var(--shadow-sm);transition:.25s}
        .store-modern:hover{transform:translateY(-5px);box-shadow:0 18px 38px rgba(17,27,80,.11)}
        .store-modern>img{display:block;width:100%;height:175px;object-fit:cover}
        .store-modern-body{padding:17px}
        .store-label{display:flex;justify-content:space-between;gap:8px;color:var(--purple);font-size:10px;font-weight:800;letter-spacing:.45px}
        .store-open{color:var(--green);letter-spacing:0;font-size:12px}
        .store-shut{color:var(--muted);letter-spacing:0;font-size:12px}
        .store-modern h3{font-family:var(--font-display);font-size:24px;margin:10px 0 6px;overflow-wrap:anywhere}
        .store-modern p{font-size:13px;line-height:1.55;color:var(--muted);margin:0;min-height:41px}
        .store-bottom{display:flex;justify-content:space-between;align-items:center;gap:8px;border-top:1px solid var(--line);padding-top:13px;margin-top:13px}
        .store-bottom small{font-size:11px;color:var(--muted)}
        .store-bottom span{font-size:12px;color:var(--purple);font-weight:800;white-space:nowrap}
        .store-rating{font-weight:700;color:var(--ink,#111b50)!important}.store-rating span{color:#f5a524}
        .store-link:after{content:"";position:absolute;inset:0;border-radius:21px}
        .store-link:focus-visible{outline:0}
        .store-link:focus-visible:after{outline:3px solid var(--purple);outline-offset:-3px}
        .store-directions{position:relative;z-index:1;display:inline-block;margin:6px 0 -6px -8px;padding:8px;font-size:12px;font-weight:800;color:var(--purple)}
        .store-directions:hover{text-decoration:underline}
        /* A lodge's Book Now, beside Get Directions, or below it on a narrow card. */
        .store-foot{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0 8px}
        .store-book{position:relative;z-index:1;flex:0 1 auto;display:grid;place-items:center;min-height:40px;margin-top:8px;padding:8px 16px;border-radius:10px;background:var(--purple);color:var(--white);font-size:12px;font-weight:800;white-space:nowrap}
        .store-book:hover{background:var(--purple2)}
        .store-empty{color:var(--muted);font-size:14px;margin:0}
        @media(max-width:1050px){.storegrid-modern{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:760px){
            .storegrid-modern{grid-template-columns:1fr 1fr;gap:11px}
            .store-modern>img{height:130px}
            .store-modern-body{padding:12px}
            .store-modern h3{font-size:18px}
            .store-modern p{font-size:11px;min-height:55px}
            .store-label{font-size:9px}
            .store-bottom{align-items:flex-start;flex-direction:column;gap:7px}
        }
    </style>
@endpush

<section class="stores-section">
    <div class="wrap">
        <div class="sectionhead">
            <div>
                <div class="kicker">{{ $storesTopRated ? 'TOP RATED BY CUSTOMERS' : 'MEET YOUR NEIGHBOURHOOD' }}</div>
                <h2>{{ $storesTopRated ? 'Top-rated local stores' : 'Popular local stores' }}</h2>
                <p>{{ $storesTopRated ? 'Stores our customers love, based on verified purchase reviews.' : 'Discover trusted businesses and independent sellers around you.' }}</p>
            </div>
            <a class="textlink" href="{{ route('customer.stores') }}">View all stores &#8599;</a>
        </div>

        {{-- Location-aware, for the same reason the products strip is. --}}
        @if ($storeCards === [])
            @if ($locationLabel !== null)
                <p class="store-empty">No stores deliver to pincode {{ $locationLabel }} yet. Choose
                    &ldquo;Show everywhere&rdquo; in the location box to browse every store.</p>
            @else
                <p class="store-empty">No stores are trading just yet. New businesses are being approved — please
                    check back shortly.</p>
            @endif
        @else
            <div class="storegrid storegrid-modern">
                @foreach ($storeCards as $card)
                    <article class="store-modern">
                        {{-- The name's link covers the whole card; the directions and Book Now links lie above it. --}}
                        <img src="{{ $card['photo'] }}" alt="{{ $card['name'] }}" loading="lazy">
                        <div class="store-modern-body">
                            <div class="store-label">
                                <span>{{ \Illuminate\Support\Str::upper($card['vertical']) }}</span>
                                @if ($card['isOpen'])
                                    <span class="store-open">&#9673; Open now</span>
                                @else
                                    <span class="store-shut">&#9673; Closed</span>
                                @endif
                            </div>
                            <h3><a class="store-link" href="{{ $card['url'] }}">{{ $card['name'] }}</a></h3>
                            @if ($card['rating'])
                                <p class="store-rating"><span>&#9733;</span> {{ $card['rating'] }}</p>
                            @else
                                <p>{{ $card['vertical'] }} store on {{ \App\Support\BusinessName::current() }}.</p>
                            @endif
                            <div class="store-bottom">
                                <small>&#9673; {{ $card['city'] }}</small>
                                <span>Visit store &#8599;</span>
                            </div>
                            <div class="store-foot">
                                <x-shop.directions class="store-directions" :url="$card['directionsUrl']" :name="$card['name']" />
                                @if ($card['bookUrl'] !== null)
                                    <a class="store-book" href="{{ $card['bookUrl'] }}" aria-label="Book Now {{ $card['name'] }}">Book Now</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
