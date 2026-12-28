{{--
    A service's own price, then Add and Book Now or Request Quote alone, on its
    card on /services and /services/category/{category}.

    Expects: $service, an Item of ServiceRepository::serviceDirectoryQuery().
    Optional: $note, said under the price.
    The page's css includes service.service-card-css.
--}}
@include('customer::catalog.price-tag', ['tag' => \App\Support\PriceTag::forService($service)])
@isset($note) <em>{{ $note }}</em> @endisset
@include('customer::service.card-buttons', [
    'look' => 'rowbtn',
    'itemId' => (int) $service->id,
    'name' => $service->name,
    'url' => $service->publicUrl(),
    'quote' => $service->isQuotationOnly(),
])
