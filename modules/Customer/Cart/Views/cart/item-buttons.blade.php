{{--
    cart.card-button for a card drawn from an Item. Expects: $item, $look,
    $inCart, item id => quantity, and $bookable, the service ids of
    AddsServicesAtTheirShop::bookableAmong().
--}}
@include('customer::cart.card-button', [
    'itemId' => (int) $item->id,
    'name' => $item->name,
    'url' => $item->publicUrl(),
    'service' => $item->kind === \App\Enums\ItemKind::Service,
    'quote' => $item->isQuotationOnly(),
    'variable' => $item->isVariable(),
    'quantity' => $inCart[$item->id] ?? 0,
    'bookable' => in_array((int) $item->id, $bookable, true),
])
