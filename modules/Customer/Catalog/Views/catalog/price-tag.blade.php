{{--
    The common price display (points 53, 56, 57) — one look for products, food
    and services everywhere a listing is shown. `$tag` is an App\Support\PriceTag:
    selling price, the original struck through and "% OFF" only for a genuine
    discount, "From" for a choice or a starting price, "Request Quote" for a
    quotation service. Nothing is worked out here.
--}}
<span class="ptag">
    @if ($tag->quote)
        <span class="price">Request Quote</span>
    @else
        <span class="price">{{ $tag->from ? 'From ' : '' }}{{ $tag->selling?->format() }}</span>
        @if ($tag->original !== null)
            <span class="ptag-was">{{ $tag->original->format() }}</span>
            <span class="ptag-off">{{ $tag->percentOff }}% OFF</span>
        @endif
    @endif
</span>
