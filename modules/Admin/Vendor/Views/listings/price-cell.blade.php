{{-- Point 69: the same rules as the storefront — Request Quote, From, original struck through. --}}
@php($tag = \App\Support\PriceTag::for($row))
@if ($tag->quote)
    <span class="badge badge-light-info">Request Quote</span>
@else
    {{ $tag->text() }}
    @if ($tag->original)
        <del class="f-light ms-1">{{ $tag->original->format() }}</del>
    @endif
@endif
