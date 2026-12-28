{{--
    Popular products, the view of Home\Livewire\PopularProducts. Automatic: the
    most sold items of the last 30 days, then the most viewed, then the newest
    until the strip is full. Every one is published, in stock, not withdrawn by
    admin, and owned by an approved store. The ranking and the filter live in
    PopularItemRepository, not here.

    The design's struck-through "old" price and star rating are dropped: there
    is no compare-at price column and no reviews table, and inventing either
    would be a field no requirement needs. Price is rendered by
    App\Support\Money from integer paise.

    The photo and the name open the product. The card itself is no link: a
    button may not sit inside one.
--}}
@push('styles')
    <style>
        .productgrid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
        .product{position:relative;display:flex;flex-direction:column;border:1px solid var(--line);border-radius:var(--radius-md);overflow:hidden;background:var(--white);box-shadow:var(--shadow-sm);transition:.2s}
        .product:hover{transform:translateY(-4px);box-shadow:0 18px 38px rgba(17,27,80,.11)}
        .productvisual{display:block;height:190px;position:relative;overflow:hidden;background:var(--surface)}
        .productvisual img{width:100%;height:100%;object-fit:cover;transition:.4s}
        .product:hover .productvisual img{transform:scale(1.05)}
        .productbody{flex:1;display:flex;flex-direction:column;align-items:flex-start;padding:14px}
        .productbody small{font-size:11px;color:var(--muted)}
        .productbody h3{font-size:15px;margin:6px 0 9px}
        .productbody h3 a:hover{color:var(--purple)}
        /* Pushed to the bottom, so the buttons of one row line up. */
        .productbtn,.productbody .cardbtns{width:100%;margin-top:auto}
        .productbody .ptag{margin-bottom:13px}
        .productbtn{display:grid;place-items:center;min-height:40px;border:1px solid var(--purple);background:var(--white);color:var(--purple);border-radius:10px;padding:10px;text-align:center;font-size:12px;font-weight:800;transition:.2s}
        .productbtn:hover{background:var(--purple);color:var(--white)}
        .productbtn[disabled]{opacity:.6}
        @include('customer::cart.card-button-css')
        .cardstep{border-radius:10px;background:var(--white);color:var(--purple);box-shadow:inset 0 0 0 1px var(--purple)}
        @media(hover:hover){.cardstep button:hover{background:var(--purple);color:var(--white)}}
        .cardbuy{background:var(--purple);color:var(--white)}
        .cardbuy:hover{background:var(--purple2)}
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
                    <article class="product" wire:key="card-{{ $card['id'] }}">
                        {{-- Outside the link, so a tap saves without opening the product. A service is booked, not saved. --}}
                        @unless ($card['service'])
                            @include('customer::engagement.card-heart', ['itemId' => $card['id']])
                        @endunless
                        @include('customer::engagement.share-button', ['name' => $card['name'], 'url' => $card['url']])
                        <a class="productvisual" href="{{ $card['url'] }}" tabindex="-1" aria-hidden="true">
                            <img src="{{ $card['photo'] }}" alt="{{ $card['name'] }}" loading="lazy">
                        </a>
                        <div class="productbody">
                            <small>{{ $card['category'] }} &middot; {{ $card['store'] }}</small>
                            <h3>@include('customer::catalog.food-dot', ['foodType' => $card['food']]) <a href="{{ $card['url'] }}">{{ $card['name'] }}</a></h3>
                            @include('customer::catalog.price-tag', ['tag' => $card['tag']])
                            @include('customer::cart.card-button', [
                                'look' => 'productbtn',
                                'itemId' => $card['id'],
                                'name' => $card['name'],
                                'url' => $card['url'],
                                'service' => $card['service'],
                                'quote' => $card['tag']->quote,
                                'variable' => $card['variable'],
                                'quantity' => $inCart[$card['id']] ?? 0,
                            ])
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

@include('customer::shell.notify-script')
