{{--
    Category listing — /c/{category}.

    Content is the <main> of
    `Zoone One final Design Front view/zoone_one_product_category_listing.html`.
    Header, footer and the announcement bar come from the shell; that page's own
    chrome and its #zoone-demo-nav are dropped.

    What the design shows and this screen does not: a strike-through MRP with a
    "% OFF" badge, a star rating, a wishlist heart, and the "Customer rating",
    "Availability" and "Offers" filter groups. There is no MRP column, no
    ratings table and no offers domain behind any of them, and the availability
    filter is already implicit — a listed row is in stock by definition.
    CLAUDE.md forbids inventing data to decorate a page.

    Pagination is server-side (Livewire\WithPagination); the sort select and the
    sub-category strip both reset to page one.
--}}
@push('styles')
    <style>
        @include('customer::catalog.listing-css')
    </style>
@endpush

<main id="catalog-listing">
    <section class="page-hero">
        <div class="wrap">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('customer.home') }}">Home</a> &rsaquo;
                <a href="{{ route('customer.categories') }}">Categories</a>
                @if ($shelf->businessType())
                    &rsaquo; {{ $shelf->businessType()->label() }}
                @endif
                &rsaquo; {{ $shelf->name }}
            </nav>

            <div class="hero-row">
                <div class="hero-title">
                    <img class="hero-thumb" src="{{ \App\Support\CategoryImageUrl::orPlaceholder($shelf->image_path) }}"
                        alt="{{ $shelf->name }}">
                    <div>
                    <h1>Explore {{ $shelf->name }}</h1>
                    <p>
                        Discover {{ Str::lower($shelf->name) }} from approved local stores
                        and sellers around you.
                    </p>
                    </div>
                </div>
                <div class="hero-stat">
                    <b>{{ $items->total() }}</b>
                    <span>{{ Str::plural('product', $items->total()) }} to explore</span>
                </div>
            </div>
        </div>
    </section>

    <div class="wrap">
        <nav class="subcats" aria-label="Sub-categories">
            <button type="button" class="{{ $subs === [] ? 'active' : '' }}" wire:click="selectSub">
                All {{ $shelf->name }}
            </button>
            @foreach ($subcategories as $child)
                <button type="button"
                    class="{{ in_array((int) $child->id, $subs, true) ? 'active' : '' }}"
                    wire:click="selectSub({{ (int) $child->id }})">
                    {{ $child->name }}
                </button>
            @endforeach
        </nav>

        <div class="promo-strip">
            <div>
                <b>Shop {{ Str::lower($shelf->name) }} close to home</b>
                <p>Every store here is approved by {{ \App\Support\BusinessName::current() }} before it can list a product.</p>
            </div>
            <span class="promo-tag">LOCAL STORES &#8599;</span>
        </div>

        <div class="listing-layout">
            <aside class="filters" id="filters">
                <div class="filter-head">
                    <b>Filters</b>
                    <button class="clear" type="button" wire:click="clearFilters">Clear all</button>
                </div>

                <div class="filter-group">
                    <h4>Search</h4>
                    <div class="field" data-field="search">
                        <label for="search" class="sr-only">Search this category by name or tag</label>
                        <input id="search" type="search" maxlength="100" placeholder="Name or tag, e.g. spicy"
                            wire:model="search" wire:keydown.enter="applyFilters"
                            style="width:100%;padding:9px 11px;border:1px solid #dfe3ee;border-radius:10px">
                        @error('search')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="filter-group">
                    <h4>Sub-category</h4>
                    @forelse ($subcategories as $child)
                        <label>
                            <input type="checkbox" value="{{ (int) $child->id }}" wire:model.live="subs">
                            {{ $child->name }}
                        </label>
                    @empty
                        <p class="filter-note">{{ $shelf->name }} has no sub-categories.</p>
                    @endforelse
                </div>

                <div class="filter-group">
                    <h4>Price range</h4>
                    <div class="price-inputs">
                        <div class="field" data-field="minPrice">
                            <label for="minPrice" class="sr-only">Lowest price in rupees</label>
                            <input id="minPrice" type="number" min="0" step="1" inputmode="numeric"
                                placeholder="Min &#8377;" wire:model="minPrice">
                            @error('minPrice')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="field" data-field="maxPrice">
                            <label for="maxPrice" class="sr-only">Highest price in rupees</label>
                            <input id="maxPrice" type="number" min="0" step="1" inputmode="numeric"
                                placeholder="Max &#8377;" wire:model="maxPrice">
                            @error('maxPrice')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <button class="apply" type="button" wire:click="applyFilters" wire:loading.attr="disabled">
                    Apply filters
                </button>
            </aside>

            <section class="results">
                <div class="results-top">
                    <div>
                        <h2>{{ $shelf->name }}</h2>
                        <p>
                            Showing {{ $items->count() }} of {{ $items->total() }}
                            {{ Str::plural('product', $items->total()) }} from approved local sellers
                        </p>
                    </div>
                    <label for="sort" class="sr-only">Sort products</label>
                    <select class="sort" id="sort" wire:model.live="sort">
                        <option value="recommended">Sort: Recommended</option>
                        <option value="price-asc">Price: Low to High</option>
                        <option value="price-desc">Price: High to Low</option>
                        <option value="newest">Newest first</option>
                        <option value="name">Name: A to Z</option>
                    </select>
                </div>

                {{-- Location-aware: clearing the filters cannot widen the
                     header's location, so it must not be the advice given. --}}
                @if ($items->isEmpty())
                    <div class="empty-note">
                        @if ($locationLabel !== null)
                            No products in this category reach pincode {{ $locationLabel }}. Choose
                            &ldquo;Show everywhere&rdquo; in the location box at the top to browse every store.
                        @else
                            No products match your current filters.
                        @endif
                    </div>
                @else
                    <div class="product-grid" id="productGrid">
                        @foreach ($items as $card)
                            @include('customer::catalog.listing-card', ['card' => $card])
                        @endforeach
                    </div>
                @endif

                {{ $items->links('customer::catalog.listing-pagination') }}
            </section>
        </div>
    </div>
</main>

@push('scripts')
    <script>
        document.addEventListener('livewire:init', function () {
            /* The shell owns the toast; this only hands it the message. */
            Livewire.on('catalog-notice', function (payload) {
                var detail = Array.isArray(payload) ? payload[0] : payload;

                window.notify(detail && detail.message ? detail.message : 'Done.');
            });
        });
    </script>
@endpush
