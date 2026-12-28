{{--
    Shop, name, price and, for one that cannot be bought or booked, the reason:
    the text of a card on My Wishlist and Recently Viewed. A service shows its
    price as on every service card. Expects: $row, $item, $reason (null when
    available)
--}}
<div class="eg-vendor">{{ $item?->seller?->store_name ?? \App\Support\BusinessName::current().' store' }}</div>
<h3>
    @if ($reason === null)
        <a href="{{ $item->publicUrl() }}">{{ $row->item_name }}</a>
    @else
        {{ $row->item_name }}
    @endif
</h3>
@if ($item?->kind === \App\Enums\ItemKind::Service)
    @include('customer::catalog.price-tag', ['tag' => \App\Support\PriceTag::forService($item)])
@else
    <div class="price">{{ \App\Support\Money::fromPaise((int) $row->item_price_paise)->format() }}</div>
@endif
@if ($reason !== null)
    <div class="eg-off">{{ $reason }}</div>
@endif
