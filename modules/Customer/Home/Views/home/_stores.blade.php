{{--
    Popular local stores. Real data: approved stores only — the one status
    allowed to trade — selected by SellerRepository, which never joins KYC
    documents, commission slabs or payout figures.

    The design's star rating and "1.2 km away" are dropped: there is no
    reviews table, and a distance needs a location the storefront does not ask
    a guest for. The slots carry real facts instead — the vertical, whether
    the store is trading right now (Seller::isOpenNow(), IST), and its city.
    Store artwork is the design's Unsplash placeholder set: there is no image
    column on `sellers` and none was invented.
--}}
@push('styles')
    <style>
        .storegrid-modern{display:grid;grid-template-columns:repeat(4,1fr);gap:17px}
        .store-modern{border:1px solid var(--line);border-radius:21px;overflow:hidden;background:var(--white);box-shadow:var(--shadow-sm);transition:.25s}
        .store-modern:hover{transform:translateY(-5px);box-shadow:0 18px 38px rgba(17,27,80,.11)}
        .store-modern>a>img{display:block;width:100%;height:175px;object-fit:cover}
        .store-modern-body{padding:17px}
        .store-label{display:flex;justify-content:space-between;gap:8px;color:var(--purple);font-size:10px;font-weight:800;letter-spacing:.45px}
        .store-open{color:var(--green);letter-spacing:0;font-size:12px}
        .store-shut{color:var(--muted);letter-spacing:0;font-size:12px}
        .store-modern h3{font-family:var(--font-display);font-size:24px;margin:10px 0 6px}
        .store-modern p{font-size:13px;line-height:1.55;color:var(--muted);margin:0;min-height:41px}
        .store-bottom{display:flex;justify-content:space-between;align-items:center;gap:8px;border-top:1px solid var(--line);padding-top:13px;margin-top:13px}
        .store-bottom small{font-size:11px;color:var(--muted)}
        .store-bottom span{font-size:12px;color:var(--purple);font-weight:800;white-space:nowrap}
        .store-empty{color:var(--muted);font-size:14px;margin:0}
        @media(max-width:1050px){.storegrid-modern{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:760px){
            .storegrid-modern{grid-template-columns:1fr 1fr;gap:11px}
            .store-modern>a>img{height:130px}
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
                <div class="kicker">MEET YOUR NEIGHBOURHOOD</div>
                <h2>Popular local stores</h2>
                <p>Discover trusted businesses and independent sellers around you.</p>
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
                        <a href="{{ $card['url'] }}">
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
                                <h3>{{ $card['name'] }}</h3>
                                <p>{{ $card['vertical'] }} store on ZOONE ONE.</p>
                                <div class="store-bottom">
                                    <small>&#9673; {{ $card['city'] }}</small>
                                    <span>Visit store &#8599;</span>
                                </div>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
