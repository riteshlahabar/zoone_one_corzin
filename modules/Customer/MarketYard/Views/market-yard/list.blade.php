{{--
    `/market-yard` — traders and suppliers, from the traders listing design.

    The <main> of the design only; the shell owns the chrome. Everything shown
    is what sellers and the admin filled in; a blank part is left out. Page CSS
    is in market-yard.list-styles, scoped to #traderList.

    Expects: $traders (paginator of TraderCard), $categories, $marketNames, $pincode (?string),
    $measured, $heroImage (?path), and SendsStoreEnquiry's $enquiryStore, $enquiryProducts
--}}
@php
    use App\Enums\SupplierType;
    use App\Enums\TraderOrderBand;
    use App\Enums\TraderSort;
    use App\Support\CategoryImageUrl;
    use App\Trader\TraderListing;

    $hero = CategoryImageUrl::for($heroImage);
@endphp
<main id="traderList" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places') }}" wire:navigate>Nearby Places</a> &nbsp;&rsaquo;&nbsp;
        <b>Traders &amp; Suppliers</b>
    </div>

    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow">WHOLESALE SOURCING &bull; DIRECT CONNECTIONS</div>
            <h1>Find trusted traders.<br>Source with confidence.</h1>
            <p>Discover agricultural traders and suppliers, compare the products they deal in and contact them
                directly for wholesale and bulk purchase enquiries.</p>
        </div>
        @if ($hero !== null)
            <div class="hero-art"><img src="{{ $hero }}" alt=""></div>
        @endif
    </section>

    <form class="search-panel" wire:submit="find" novalidate>
        <div class="search-grid">
            <div class="field" data-field="search">
                <label for="traderSearch">Search traders or products</label>
                <input id="traderSearch" type="search" maxlength="80" wire:model="search"
                    placeholder="e.g. Onion supplier, fruit wholesaler...">
            </div>
            <div class="field">
                <label for="traderCategory">Commodity category</label>
                <select id="traderCategory" wire:model="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option->slug }}">{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="traderMarket">Market / location</label>
                <select id="traderMarket" wire:model="market">
                    <option value="">All locations</option>
                    @foreach ($marketNames as $name)
                        <option value="{{ $name }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="search-btn" wire:loading.attr="disabled" wire:target="find">Search Suppliers&nbsp; &rarr;</button>
        </div>
        @error('search')<span class="field-error">{{ $message }}</span>@enderror
    </form>

    @if ($categories->isNotEmpty())
        <section class="section browse">
            <div class="section-head">
                <div>
                    <div class="eyebrow">BROWSE SUPPLIERS</div>
                    <h2>Find suppliers by category</h2>
                    <p>Choose a commodity group to narrow down relevant traders.</p>
                </div>
                <button type="button" class="link" wire:click="pickCategory" x-data
                    x-on:click="document.getElementById('supplierList').scrollIntoView({behavior: 'smooth', block: 'start'})">View all suppliers &#8599;</button>
            </div>
            <div class="category-grid" x-data>
                @foreach ($categories as $tile)
                    <button type="button" @class(['category', 'active' => $category === $tile->slug]) wire:key="tile-{{ $tile->id }}"
                        wire:click="pickCategory('{{ $tile->slug }}')" aria-pressed="{{ $category === $tile->slug ? 'true' : 'false' }}"
                        x-on:click="document.getElementById('supplierList').scrollIntoView({behavior: 'smooth', block: 'start'})">
                        <span class="cat-icon">
                            @if ($image = CategoryImageUrl::small($tile->image_path))
                                <img src="{{ $image }}" alt="" loading="lazy">
                            @else
                                <span aria-hidden="true">&#10022;</span>
                            @endif
                        </span>
                        <b>{{ $tile->name }}</b>
                    </button>
                @endforeach
                <button type="button" @class(['category', 'active' => $category === '']) wire:click="pickCategory"
                    aria-pressed="{{ $category === '' ? 'true' : 'false' }}"
                    x-on:click="document.getElementById('supplierList').scrollIntoView({behavior: 'smooth', block: 'start'})">
                    <span class="cat-icon" aria-hidden="true">&#129530;</span><b>All Commodities</b><small>Explore all suppliers</small>
                </button>
            </div>
        </section>
    @endif

    <section class="section results">
        <div class="results-head">
            <div>
                <h3>Traders &amp; suppliers near you</h3>
                <span role="status">
                    Showing {{ $traders->total() }} {{ \Illuminate\Support\Str::plural('supplier', $traders->total()) }}@if ($pincode !== null){{ $measured ? ' within '.TraderListing::KM.' km of' : ' in' }} pincode {{ $pincode }}@endif
                </span>
            </div>
            <div class="field sort">
                <label for="traderSort">Sort by</label>
                <select id="traderSort" wire:model.live="sort">
                    @foreach (TraderSort::options() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="layout">
            <aside class="filters">
                <div class="filter-title"><b>Filter suppliers</b><button type="button" wire:click="clearFilters">Clear all</button></div>
                <div class="filter-group">
                    <h4>Supplier type</h4>
                    @foreach (SupplierType::options() as $value => $label)
                        <label class="check"><input type="checkbox" value="{{ $value }}" wire:model.live="types"> {{ $label }}</label>
                    @endforeach
                </div>
                <div class="filter-group">
                    <h4>Verification</h4>
                    <label class="check"><input type="checkbox" wire:model.live="verified"> Verified suppliers only</label>
                </div>
                <div class="filter-group">
                    <h4><label for="traderMoq">Minimum order quantity</label></h4>
                    <select id="traderMoq" wire:model.live="moq">
                        <option value="">Any quantity</option>
                        @foreach (TraderOrderBand::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($marketNames !== [])
                    <div class="filter-group markets">
                        <h4>Market location</h4>
                        @foreach ($marketNames as $name)
                            <label class="check" wire:key="market-{{ $loop->index }}-{{ $name }}"><input type="checkbox" value="{{ $name }}" wire:model.live="markets"> {{ $name }}</label>
                        @endforeach
                    </div>
                @endif
            </aside>

            <div>
                <div class="supplier-list" id="supplierList">
                    @forelse ($traders as $card)
                        @include('customer::market-yard.card')
                    @empty
                        <div class="no-results">No suppliers match your filters. Try changing your search or clearing the filters.</div>
                    @endforelse
                </div>
                @include('customer::store.pager', ['paginator' => $traders, 'noun' => 'supplier'])
            </div>
        </div>
    </section>

    <section class="section trust-section">
        <div class="section-head">
            <div>
                <div class="eyebrow">BUYER CONFIDENCE</div>
                <h2>Source with more confidence</h2>
                <p>Useful details that help buyers assess a supplier before making contact.</p>
            </div>
        </div>
        <div class="trust-strip">
            <div class="trust"><span class="trust-icon" aria-hidden="true">&#10003;</span><div><b>Business verification</b><small>The Verified badge marks a store approved by {{ \App\Support\BusinessName::current() }}.</small></div></div>
            <div class="trust"><span class="trust-icon" aria-hidden="true">&#9733;</span><div><b>Buyer ratings &amp; reviews</b><small>Read feedback from other buyers.</small></div></div>
            <div class="trust"><span class="trust-icon" aria-hidden="true">&#128230;</span><div><b>Clear supply information</b><small>See products, grades, minimum order and stock.</small></div></div>
        </div>
    </section>

    @include('customer::enquiry.window')
</main>

@include('customer::market-yard.list-styles')
