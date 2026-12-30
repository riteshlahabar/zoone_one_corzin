{{-- What a trader supplies. Not sold online, so a card leads to the enquiry window of a seller's store.
     Expects: $trader, $isStore, $products (paginator of TraderProduct) --}}
@php
    use App\Enums\ProduceGrade;
    use App\Support\PlacePhotoUrl;
    use App\Trader\TradePrice;
@endphp
<section class="section products-section">
    <div class="section-head">
        <div>
            <div class="eyebrow">SUPPLIER CATALOGUE</div>
            <h2>Products supplied</h2>
            <p>Explore available commodities and enquire for current rates and quantities.</p>
        </div>
    </div>
    <div class="catalogue-panel">
        <div class="catalogue-tools">
            <input type="search" maxlength="80" aria-label="Search products" placeholder="Search products..." wire:model.live.debounce.400ms="productSearch">
            <select aria-label="Grade" wire:model.live="grade">
                <option value="">All grades</option>
                @foreach (ProduceGrade::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
    @if ($products->isEmpty())
        <p class="empty-products" role="status">No products match your search.</p>
    @else
        <div class="products">
            @foreach ($products as $product)
                <article class="product" wire:key="product-{{ $product->id }}">
                    <img src="{{ $product->smallPhotoUrl() ?? asset(PlacePhotoUrl::PLACEHOLDER) }}" alt="" loading="lazy">
                    <div class="product-body">
                        <h4>{{ $product->name }}</h4>
                        <p>{{ $product->gradeLine() }}</p>
                        <div class="product-price">
                            @if ($product->asksForPrice()) {{ TradePrice::ASK }}
                            @else {{ TradePrice::range($product->price_from_paise, $product->price_to_paise) }} <small>/ {{ $product->price_unit->label() }}</small> @endif
                        </div>
                        <div class="product-bottom">
                            <span class="stock">&#9679; {{ $product->stock->label() }}</span>
                            @if ($isStore)
                                <button type="button" wire:click="openEnquiry({{ $trader->id() }}, {{ $product->id }})" wire:loading.attr="disabled"
                                    aria-label="Enquire about {{ $product->name }}">Enquire</button>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        @include('customer::store.pager', ['paginator' => $products, 'noun' => 'product'])
    @endif
</section>
