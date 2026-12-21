{{--
    `/categories` — the public category directory.

    Content is the <main> of
    `Zoone One final Design Front view/zoone_one_all_categories.html`: the hero,
    the quick-chip rail and the category grid. Header, footer and the
    announcement bar come from `customer::layouts.app` and appear nowhere here.

    The design's twelve hard-coded category tiles are replaced by the real
    taxonomy: one section per active vertical, one card per active root
    category. The design's "Explore services by category" and "Find useful
    places nearby" blocks are NOT rendered — the domain has no bookable
    service and no place of interest, so every tile in them would be a dead
    link to a feature that does not exist. Recorded in
    docs/map/customer-categories.md.
--}}
<main id="top">
    @push('styles')
        @include('customer::catalog.categories-styles')
    @endpush

    <section @class(['hero', 'has-page-banner' => $pageBanner])>
        <div class="wrap">
            <div class="breadcrumb">
                <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp; All Categories
            </div>
        </div>

        @if ($pageBanner)
            @include('customer::shell.page-banner', ['heading' => 'Everything you need, all in one place.'])
        @else
            <div class="wrap">
                <div class="hero-grid">
                    <div>
                        <span class="eyebrow">EXPLORE THE POSSIBILITIES</span>
                        <h1>Everything you need,<br><span>all in one place.</span></h1>
                        <p>
                            Discover products from local stores across every category on {{ \App\Support\BusinessName::current() }}.
                            Find what you need, right where you need it.
                        </p>
                    </div>

                    <div class="hero-art">
                        <div class="artcopy">
                            <small>ONE PLATFORM &middot; ENDLESS CHOICES</small>
                            <h2>Your neighbourhood, connected.</h2>
                            <p>Shop smarter. Discover more nearby.</p>
                        </div>
                        <div class="articon" aria-hidden="true">&#8982;</div>
                    </div>
                </div>
            </div>
        @endif
    </section>

    @if ($verticals->isEmpty())
        <section>
            <div class="wrap">
                <div class="panel cat-empty">
                    <h2>No categories are published yet.</h2>
                    <p>Browse the stores already on {{ \App\Support\BusinessName::current() }} while the catalogue fills up.</p>
                    <a class="btn primary" href="{{ route('customer.stores') }}">Browse stores &#8599;</a>
                </div>
            </div>
        </section>
    @else
        <div class="quick">
            <nav class="wrap quickrow" aria-label="Jump to a category group">
                <a class="chip active" href="#top">All Categories</a>
                @foreach ($verticals as $vertical)
                    <a class="chip" href="#vertical-{{ $vertical->slug }}">{{ $vertical->name }}</a>
                @endforeach
            </nav>
        </div>

        @foreach ($verticals as $vertical)
            @include('customer::catalog.categories-vertical', [
                'vertical' => $vertical,
                'soft' => $loop->even,
            ])
        @endforeach
    @endif

    @push('scripts')
        <script>
            /* The chip rail marks what you jumped to. Design behaviour, page-local. */
            document.querySelectorAll('.quickrow .chip').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    document.querySelectorAll('.quickrow .chip').forEach(function (other) {
                        other.classList.remove('active');
                    });
                    chip.classList.add('active');
                });
            });
        </script>
    @endpush
</main>
