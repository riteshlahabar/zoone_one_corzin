{{--
    `/services` — content is the <main> of `zoone_one_service_category_listing.html`.
    The shell owns the chrome. Page CSS is the design's, scoped to #serviceDirectory.
--}}
<main id="serviceDirectory" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <b>Services</b>
    </div>

    <section @class(['hero', 'has-page-banner' => $pageBanner])>
        @includeWhen($pageBanner, 'customer::shell.page-banner', ['heading' => 'Find the right help. Right around the corner.'])
        <div class="hero-copy">
            @unless ($pageBanner)
                <div class="eyebrow">LOCAL SERVICES, MADE SIMPLE</div>
                <h1>Find the right help.<br>Right around the corner.</h1>
                <p>Explore trusted local professionals, compare services and book a time that fits your day.</p>
            @endunless
            <div data-field="search">
                <div class="searchbar">
                    <label class="sr-only" for="serviceSearch">Search services</label>
                    <input id="serviceSearch" type="search" maxlength="80" wire:model.live.debounce.500ms="search"
                        placeholder="What service are you looking for?">
                    <button type="button" onclick="document.getElementById('providers').scrollIntoView({behavior:'smooth'})">
                        Search services&nbsp; &rarr;</button>
                </div>
                @error('search') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @unless ($pageBanner)
            <div class="hero-art" aria-hidden="true">
                <div class="orb"></div>
                <div class="float one">&#10022; &nbsp; Local experts</div>
                <div class="float two">&check; &nbsp; Easy booking</div>
            </div>
        @endunless
    </section>

    @if ($categories->isNotEmpty())
        <section class="section">
            <div class="section-head">
                <div>
                    <div class="kicker">FIND YOUR SERVICE</div>
                    <h2>Explore services by category</h2>
                    <p>From everyday essentials to expert help, find a service for every need.</p>
                </div>
            </div>
            <div class="category-row">
                @foreach ($categories as $category)
                    <a class="cat" href="{{ route('customer.services.category', ['category' => $category->slug]) }}" wire:navigate>
                        <img class="cat-icon" src="{{ \App\Support\CategoryImageUrl::smallOrPlaceholder($category->image_path) }}" alt="" loading="lazy">
                        <b>{{ $category->name }}</b>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="section" style="padding-top:5px" id="providers">
        <div class="section-head">
            <div>
                <div class="kicker">{{ $locationLabel ? 'POPULAR NEAR YOU' : 'SERVICES' }}</div>
                <h2>Recommended services</h2>
                <p>Explore local professionals and find the right match for your needs.</p>
            </div>
        </div>

        <div class="content-layout">
            <aside class="filters">
                <div class="filter-head">
                    <b>Filter services</b>
                    <button type="button" class="clear linkbtn" wire:click="clearFilters">Clear all</button>
                </div>
                @if ($categories->isNotEmpty())
                    <div class="filter-group" data-field="categoryIds">
                        <h4>Service category</h4>
                        @foreach ($categories as $category)
                            <label><input type="checkbox" value="{{ $category->id }}" wire:model.live="categoryIds"> {{ $category->name }}</label>
                        @endforeach
                    </div>
                @endif
                <div class="filter-group" data-field="minRating">
                    <h4>Provider rating</h4>
                    <label><input type="radio" value="0" wire:model.live="minRating"> Any rating</label>
                    <label><input type="radio" value="4.5" wire:model.live="minRating"> &#9733;&#9733;&#9733;&#9733;&#9733; 4.5 &amp; above</label>
                    <label><input type="radio" value="4" wire:model.live="minRating"> &#9733;&#9733;&#9733;&#9733; 4.0 &amp; above</label>
                </div>
                <div class="filter-group">
                    <h4>Starting price</h4>
                    <div class="price-inputs">
                        <span data-field="minPrice"><input type="number" min="0" placeholder="Min ₹" aria-label="Minimum price in rupees" wire:model.live.debounce.600ms="minPrice"></span>
                        <span data-field="maxPrice"><input type="number" min="0" placeholder="Max ₹" aria-label="Maximum price in rupees" wire:model.live.debounce.600ms="maxPrice"></span>
                    </div>
                    @error('minPrice') <span class="field-error">{{ $message }}</span> @enderror
                    @error('maxPrice') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="filter-group" data-field="today">
                    <h4>Availability</h4>
                    <label><input type="checkbox" wire:model.live="today"> Available today</label>
                </div>
            </aside>

            <div>
                <div class="results-top">
                    <div>
                        <strong>Popular services</strong><br>
                        <span>{{ $services->total() }} {{ \Illuminate\Support\Str::plural('service', $services->total()) }}{{ $locationLabel ? ' serving '.$locationLabel : '' }}</span>
                    </div>
                    <div data-field="sort">
                        <label class="sr-only" for="serviceSort">Sort services</label>
                        <select class="sort" id="serviceSort" wire:model.live="sort">
                            <option value="recommended">Recommended</option>
                            <option value="rating">Top rated</option>
                            <option value="price_asc">Price: Low to High</option>
                            <option value="price_desc">Price: High to Low</option>
                        </select>
                    </div>
                </div>

                @if ($services->isEmpty())
                    <div class="empty">
                        <b>No services match</b>
                        @if ($locationLabel)
                            No provider serves {{ $locationLabel }} with these filters yet. Try clearing filters, or choose
                            &ldquo;Show everywhere&rdquo; in the location box at the top.
                        @else
                            Try a different search, or clear some filters.
                        @endif
                    </div>
                @else
                    <div class="providers">
                        @foreach ($services as $service)
                            @include('customer::service.service-card', [
                                'rating' => $facts['ratings'][(int) $service->seller_id] ?? null,
                                'distance' => $facts['distances'][(int) $service->seller_id] ?? null,
                            ])
                        @endforeach
                    </div>
                @endif

                @include('customer::service.pager', ['paginator' => $services, 'noun' => 'service'])
            </div>
        </div>
    </section>

    <div class="trust">
        <div>
            <h3>Need help finding the right service?</h3>
            <p>Explore verified local businesses and discover services that fit your needs.</p>
        </div>
        @if (Route::has('customer.account.help'))
            <a class="btn" href="{{ route('customer.account.help') }}" wire:navigate>Contact support&nbsp; &#8599;</a>
        @endif
    </div>
</main>

@push('styles')
    <style>
        #serviceDirectory{--soft:#f7f6fc}
        #serviceDirectory .price-inputs span{width:50%;min-width:0}
        #serviceDirectory .price-inputs span input{width:100%}
        #serviceDirectory .linkbtn{border:0;background:none;padding:0;cursor:pointer}
        #serviceDirectory .empty{padding:45px;text-align:center;border:1px dashed var(--line);border-radius:18px;color:var(--muted);font-size:13px}
        #serviceDirectory .empty b{display:block;color:var(--navy);margin-bottom:7px}
        @include('customer::service.css.directory')
        @include('customer::shell.card-link-css')
        @include('customer::service.service-card-css')
        @include('customer::service.pager-css', ['scope' => '#serviceDirectory'])
    </style>
@endpush

@include('customer::shell.notify-script')
