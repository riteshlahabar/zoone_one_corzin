{{--
    The horizontal category carousel. Real data: the super-categories admin
    has switched on, in admin's own `sort_order`. Each tile goes to the
    category directory — a vertical is not a `/c/{category}` slug, so linking
    one there would 404.

    Tile artwork is the design's Unsplash placeholder set, reused in order:
    there is no image column on `super_categories` and none was invented.
--}}
@push('styles')
    <style>
        .category-slider-shell{position:relative}
        .category-slider-controls{display:flex;align-items:center;justify-content:space-between;margin:-7px 0 12px}
        .slider-hint{font-size:12px;color:var(--muted)}
        .slider-arrows{display:flex;gap:8px}
        .slider-arrows button{width:39px;height:39px;border:1px solid var(--line);background:var(--white);border-radius:50%;color:var(--purple);font-size:25px;line-height:1;box-shadow:var(--shadow-sm);transition:.2s}
        .slider-arrows button:hover{background:var(--orange);color:var(--white);border-color:var(--orange)}
        .category-grid-modern{display:flex;gap:16px;overflow-x:auto;overflow-y:hidden;scroll-snap-type:x mandatory;scroll-behavior:smooth;padding:3px 2px 17px;scrollbar-width:thin;scrollbar-color:var(--purple2) var(--purple-soft)}
        .category-grid-modern::-webkit-scrollbar{height:7px}
        .category-grid-modern::-webkit-scrollbar-track{background:var(--purple-soft);border-radius:20px}
        .category-grid-modern::-webkit-scrollbar-thumb{background:linear-gradient(90deg,var(--purple),var(--orange));border-radius:20px}
        .cat-modern{height:220px;position:relative;display:block;overflow:hidden;border-radius:21px;background:var(--purple-soft);border:1px solid rgba(17,27,80,.08);box-shadow:0 12px 28px rgba(17,27,80,.10);isolation:isolate;transition:transform .25s,box-shadow .25s}
        .category-grid-modern .cat-modern{flex:0 0 calc((100% - 48px)/4);min-width:230px;scroll-snap-align:start}
        .cat-modern:hover{transform:translateY(-6px);box-shadow:0 20px 38px rgba(17,27,80,.16)}
        .cat-modern img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
        .cat-modern:hover img{transform:scale(1.07)}
        .cat-modern:after{content:"";position:absolute;inset:0;border:1px solid rgba(255,255,255,.24);border-radius:inherit;pointer-events:none}
        .cat-shade{position:absolute;inset:0;background:linear-gradient(180deg,rgba(16,13,32,.02) 15%,rgba(16,13,32,.78) 100%)}
        .cat-content{position:absolute;left:20px;right:16px;bottom:18px;color:var(--white);display:flex;flex-direction:column;align-items:flex-start}
        .cat-content small{font-size:10px;letter-spacing:1.1px;font-weight:800;color:var(--orange-soft);margin-bottom:7px}
        .cat-content strong{font-family:var(--font-display);font-size:25px;line-height:1.15}
        .cat-content em{font-style:normal;font-size:13px;margin-top:9px;color:var(--white)}
        .cat-content em b{color:var(--orange);margin-left:5px}
        .category-footnote{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:19px;color:var(--muted);font-size:13px}
        .category-footnote span{font-weight:800;color:var(--ink);margin-right:5px}
        .category-footnote a{margin-left:auto;color:var(--purple);font-weight:800}
        .category-empty{color:var(--muted);font-size:14px;margin:0}
        @media(max-width:1050px){.category-grid-modern .cat-modern{flex-basis:calc((100% - 32px)/3)}}
        @media(max-width:760px){
            .category-grid-modern{gap:12px;padding-bottom:14px}
            .category-grid-modern .cat-modern{flex-basis:78%;min-width:245px;height:190px;border-radius:17px}
            .cat-content{left:13px;bottom:14px}
            .cat-content strong{font-size:21px}
            .cat-content small{font-size:9px}
            .cat-content em{font-size:11px}
            .category-footnote{font-size:11px}
            .category-footnote a{margin-left:0}
            .slider-hint{font-size:11px}
            .slider-arrows button{width:35px;height:35px}
        }
    </style>
@endpush

<section id="categories">
    <div class="wrap">
        <div class="sectionhead">
            <div>
                <div class="kicker">EXPLORE THE POSSIBILITIES</div>
                <h2>What are you looking for?</h2>
                <p>Shop, book and discover across the categories that matter to you.</p>
            </div>
            <a class="textlink" href="{{ route('customer.categories') }}">Browse all categories &#8599;</a>
        </div>

        @if ($categoryTiles === [])
            <p class="category-empty">Categories are being set up. Please check back shortly.</p>
        @else
            <div class="category-slider-shell">
                <div class="category-slider-controls">
                    <span class="slider-hint">Swipe or use arrows to explore</span>
                    <div class="slider-arrows">
                        <button type="button" aria-label="Scroll categories left"
                            onclick="scrollCategories(-1)">&lsaquo;</button>
                        <button type="button" aria-label="Scroll categories right"
                            onclick="scrollCategories(1)">&rsaquo;</button>
                    </div>
                </div>

                <div class="category-grid category-grid-modern" id="categoryTrack">
                    @foreach ($categoryTiles as $tile)
                        <a class="cat-modern" href="{{ $tile['url'] }}">
                            <img src="{{ $tile['photo'] }}" alt="{{ $tile['name'] }}" loading="lazy">
                            <span class="cat-shade"></span>
                            <span class="cat-content">
                                <small>SHOP LOCAL</small>
                                <strong>{{ $tile['name'] }}</strong>
                                <em>Explore <b>&#8599;</b></em>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="category-footnote">
                <span>More ways to explore</span>
                <a href="{{ route('customer.categories') }}">View all categories &rarr;</a>
            </div>
        @endif
    </div>
</section>

@push('scripts')
    <script>
        window.scrollCategories = function (direction) {
            var track = document.getElementById('categoryTrack');

            if (!track) {
                return;
            }

            var card = track.querySelector('.cat-modern');
            var step = card ? card.getBoundingClientRect().width + 16 : track.clientWidth * 0.8;

            track.scrollBy({ left: direction * step * 2, behavior: 'smooth' });
        };
    </script>
@endpush
