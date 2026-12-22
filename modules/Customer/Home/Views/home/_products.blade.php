{{--
    Popular products. Automatic: the most sold items of the last 30 days, then
    the most viewed, then the newest until the strip is full. Every one is
    published, in stock, not withdrawn by admin, and owned by an approved
    store. The ranking and the filter live in PopularItemRepository, not here.

    The design's struck-through "old" price and star rating are dropped: there
    is no compare-at price column and no reviews table, and inventing either
    would be a field no requirement needs. Price is rendered by
    App\Support\Money from integer paise.
--}}
@push('styles')
    <style>
        .productgrid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
        .product{position:relative;border:1px solid var(--line);border-radius:var(--radius-md);overflow:hidden;background:var(--white);box-shadow:var(--shadow-sm);transition:.2s}
        .product:hover{transform:translateY(-4px);box-shadow:0 18px 38px rgba(17,27,80,.11)}
        .productvisual{height:190px;position:relative;overflow:hidden;background:var(--surface)}
        .productvisual img{width:100%;height:100%;object-fit:cover;transition:.4s}
        .product:hover .productvisual img{transform:scale(1.05)}
        .productbody{padding:14px}
        .productbody small{font-size:11px;color:var(--muted)}
        .productbody h3{font-size:15px;margin:6px 0 9px}
        .product-empty{color:var(--muted);font-size:14px;margin:0}
        @media(max-width:760px){
            .productgrid{grid-template-columns:repeat(2,1fr);gap:10px}
            .productvisual{height:145px}
            .productbody{padding:11px}
        }
    </style>
@endpush

<section id="products">
    <div class="wrap">
        <div class="sectionhead">
            <div>
                <div class="kicker">FROM LOCAL STORES</div>
                <h2>Popular products</h2>
                <p>Best sellers, most viewed and new items from stores on {{ \App\Support\BusinessName::current() }}.</p>
            </div>
            <a class="textlink" href="{{ route('customer.categories') }}">Shop all products &#8599;</a>
        </div>

        {{--
            Two messages, because the two situations are not the same thing:
            nothing is on sale anywhere, or nothing reaches this pincode. Saying
            the first when it is really the second reads as a broken storefront.
        --}}
        @if ($productCards === [])
            @if ($locationLabel !== null)
                <p class="product-empty">No products reach pincode {{ $locationLabel }} yet. Choose
                    &ldquo;Show everywhere&rdquo; in the location box to browse every store.</p>
            @else
                <p class="product-empty">No products are on sale just yet. New stores are being added — please check
                    back shortly.</p>
            @endif
        @else
            <div class="productgrid">
                @foreach ($productCards as $card)
                    <article class="product">
                        {{-- Outside the link, so a tap saves without opening the product. --}}
                        @unless ($card['service'])
                            @include('customer::engagement.card-heart', ['itemId' => $card['id']])
                        @endunless
                        <a href="{{ $card['url'] }}">
                            <div class="productvisual">
                                <img src="{{ $card['photo'] }}" alt="{{ $card['name'] }}" loading="lazy">
                            </div>
                            <div class="productbody">
                                <small>{{ $card['category'] }} &middot; {{ $card['store'] }}</small>
                                <h3>@include('customer::catalog.food-dot', ['foodType' => $card['food'] ?? null]) {{ $card['name'] }}</h3>
                                @include('customer::catalog.price-tag', ['tag' => $card['tag']])
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
