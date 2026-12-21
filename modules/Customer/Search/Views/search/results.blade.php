{{--
    Search results — /search?q=…&in=….

    The design package has no search page, so this is the category listing's
    <main> (zoone_one_product_category_listing.html) without its filter rail:
    same hero, tab strip, cards, empty note and pager. The search box is the
    header's own.
--}}
@push('styles')
    <style>
        @include('customer::catalog.listing-css')
        @include('customer::store.store-card-css', ['scope' => '#catalog-listing'])
        @include('customer::search.results-css')
        #catalog-listing .subcats a{white-space:nowrap;border:1px solid var(--line);border-radius:30px;padding:10px 17px;font-size:13px;font-weight:700;color:var(--muted);background:var(--white)}
        #catalog-listing .subcats a.active,#catalog-listing .subcats a:hover{background:var(--purple);color:var(--white);border-color:var(--purple)}
        #catalog-listing .hero-row h1{overflow-wrap:anywhere}
        #catalog-listing .search-body{padding-bottom:65px}
        #catalog-listing .search-group{padding:0;margin-bottom:38px}
        #catalog-listing .see-all{color:var(--purple);font-size:13px;font-weight:800;white-space:nowrap}
        @media(min-width:951px){
            #catalog-listing .product-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
        }
    </style>
@endpush

<main id="catalog-listing">
    <section class="page-hero">
        <div class="wrap">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('customer.home') }}">Home</a> &rsaquo; Search
            </nav>
            <div class="hero-row">
                <div>
                    @if ($searchable)
                        <h1>Results for &ldquo;{{ $term }}&rdquo;</h1>
                        <p>
                            @if ($noSeller !== null)
                                You searched by pincode.
                            @elseif ($searchedPincode !== null)
                                Stores that sell to pincode {{ $searchedPincode }}, with their products, food and services.
                            @else
                                From approved local stores
                                {{ $locationLabel !== null ? 'near pincode '.$locationLabel : 'on '.\App\Support\BusinessName::current() }}.
                            @endif
                        </p>
                    @else
                        <h1>Search {{ \App\Support\BusinessName::current() }}</h1>
                        <p>Find products, food, services and stores by name or category.</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="wrap search-body">
        @if (! $searchable)
            <div class="empty-note" style="margin-top:28px">
                Type at least {{ \Modules\Customer\Search\Support\SearchCriteria::MIN_LENGTH }} characters in the
                search box at the top, then press Search.
            </div>
        @else
            <nav class="subcats" aria-label="Result type">
                <a href="{{ route('customer.search', ['q' => $term]) }}"
                    @class(['active' => $group === '']) @if ($group === '') aria-current="page" @endif>All</a>
                @foreach ($groups as $key => $label)
                    <a href="{{ route('customer.search', ['q' => $term, 'in' => $key]) }}"
                        @class(['active' => $group === $key])
                        @if ($group === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            @if ($askLocation)
                <div class="near-ask" role="status">
                    <p>Choose your location to see the nearest shops and services first.</p>
                    <button type="button" class="btn primary"
                        onclick="window.scrollTo({ top: 0, behavior: 'smooth' }); Livewire.dispatch('open-location-panel')">
                        Choose location
                    </button>
                    <button type="button" class="btn light" onclick="window.zoUseMyLocation(this)">Use my current location</button>
                </div>
            @endif

            @forelse ($results as $key => $found)
                @php($rows = $found->rows)
                <section class="search-group" wire:key="group-{{ $key }}">
                    <div class="results-top">
                        <div>
                            <h2>{{ $groups[$key] }}</h2>
                            <p>Showing {{ $rows->count() }} of {{ $rows->total() }}</p>
                            @if ($found->partial)
                                <p>Nothing here matches every word, so these are the closest.</p>
                            @endif
                        </div>
                        @if ($group === '' && $rows->hasMorePages())
                            <a class="see-all" href="{{ route('customer.search', ['q' => $term, 'in' => $key]) }}">
                                See all {{ $rows->total() }} &rarr;
                            </a>
                        @endif
                    </div>

                    @if ($key === 'store')
                        <div class="stores">
                            @foreach ($rows as $store)
                                <div class="near-cell" wire:key="store-{{ $store->id }}">
                                    @include('customer::search.near-note', ['found' => $found, 'id' => (int) $store->id])
                                    @include('customer::store.store-card', ['store' => $store])
                                </div>
                            @endforeach
                        </div>
                    @elseif ($key === 'place')
                        <div class="place-list">
                            @foreach ($rows as $entry)
                                @include('customer::place.entry-card', ['entry' => $entry])
                            @endforeach
                        </div>
                    @else
                        <div class="product-grid">
                            @foreach ($rows as $card)
                                <div class="near-cell" wire:key="item-{{ $card['id'] }}">
                                    @include('customer::search.near-note', ['found' => $found, 'id' => $card['id']])
                                    @include('customer::catalog.listing-card', ['card' => $card])
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($group !== '')
                        {{ $rows->links('customer::catalog.listing-pagination') }}
                    @endif
                </section>
            @empty
                <div class="empty-note">
                    @if ($noSeller !== null)
                        {{ $noSeller }}
                    @elseif ($searchedPincode !== null)
                        The stores that sell to pincode {{ $searchedPincode }} have nothing in {{ $groups[$group] ?? 'this list' }} yet.
                    @else
                        Nothing matches &ldquo;{{ $term }}&rdquo;{{ $group === '' ? '' : ' in '.$groups[$group] }}.
                        Check the spelling or try a shorter word.
                    @endif
                    @if ($searchedPincode === null && $group !== '')
                        <a class="see-all" href="{{ route('customer.search', ['q' => $term]) }}">Search in everything</a>
                    @endif
                    @if ($searchedPincode === null && $locationLabel !== null)
                        Products, food and services are only from stores that sell to pincode {{ $locationLabel }}; choose
                        &ldquo;Show everywhere&rdquo; in the location box at the top to search every store.
                    @endif
                </div>

                @include('customer::search.try-instead')
            @endforelse
        @endif
    </div>
</main>

@push('scripts')
    <script>
        document.addEventListener('livewire:init', function () {
            Livewire.on('catalog-notice', function (payload) {
                var detail = Array.isArray(payload) ? payload[0] : payload;

                window.notify(detail && detail.message ? detail.message : 'Done.');
            });
        });
    </script>
@endpush
