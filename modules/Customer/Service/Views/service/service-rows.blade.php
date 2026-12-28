{{--
    Up to three services of one provider on its card (/services and
    /services/category/{category}), each with its price, heart, share icon, Add
    and Book Now. The name opens the service's page.

    Expects: $services, Item rows of ServiceRepository::servicesForSellers().
    The page's css includes service.service-rows-css.
--}}
<ul class="svcrows">
    @foreach (array_slice($services, 0, 3) as $service)
        <li class="svcrow" wire:key="svcrow-{{ $service->id }}">
            <div class="svcname">
                <a href="{{ $service->publicUrl() }}" wire:navigate>{{ $service->name }}</a>
                @include('customer::catalog.price-tag', ['tag' => \App\Support\PriceTag::forService($service)])
            </div>
            <div class="rowicons">
                @include('customer::engagement.card-heart', ['itemId' => $service->id, 'heartClass' => 'row-icon'])
                @include('customer::engagement.share-button', [
                    'name' => $service->name,
                    'url' => $service->publicUrl(),
                    'shareClass' => 'card-share row-icon',
                ])
            </div>
            @include('customer::service.card-buttons', [
                'look' => 'rowbtn',
                'itemId' => (int) $service->id,
                'name' => $service->name,
                'url' => $service->publicUrl(),
                'quote' => $service->isQuotationOnly(),
            ])
        </li>
    @endforeach
</ul>
