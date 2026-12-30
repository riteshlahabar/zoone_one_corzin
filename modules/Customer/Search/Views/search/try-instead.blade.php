{{--
    Nothing was found: the nearest shops and the marketplace categories, so the
    page is never a dead end.

    Expects: $tryStores (App\Search\SearchPage), $tryCategories, $locationLabel, $searchedPincode
--}}
@if ($tryCategories->isNotEmpty())
    <section class="search-group">
        <div class="results-top"><h2>Browse a category</h2></div>
        <nav class="subcats" aria-label="Categories to try">
            @foreach ($tryCategories as $category)
                <a href="{{ \App\Places\TypePages::listOf($category->businessType()) ?? route('customer.catalog', ['category' => $category->slug]) }}">{{ $category->name }}</a>
            @endforeach
        </nav>
    </section>
@endif

@if ($tryStores->rows->isNotEmpty())
    <section class="search-group">
        <div class="results-top">
            <h2>{{ ($searchedPincode ?? $locationLabel) !== null ? 'Shops near you' : 'Shops to visit' }}</h2>
            <a class="see-all" href="{{ route('customer.stores') }}">All stores &rarr;</a>
        </div>
        <div class="stores">
            @foreach ($tryStores->rows as $store)
                <div class="near-cell" wire:key="try-{{ $store->id }}">
                    @include('customer::search.near-note', ['found' => $tryStores, 'id' => (int) $store->id])
                    @include('customer::store.store-card', ['store' => $store])
                </div>
            @endforeach
        </div>
    </section>
@endif
