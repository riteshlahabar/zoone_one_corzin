{{--
    The services the customer added at one shop, booked together with its one
    Book Now. They are not part of the products' total or checkout.

    $shop — seller, services (booked: App\Booking\BundledService, from) and
            note, from ShowsAddedServices::addedServices()
--}}
@php($seller = $shop['seller'])
<div class="vendor" wire:key="services-{{ $seller->id }}">
    <div class="vendorhead">
        @include('customer::cart.shop-name', ['seller' => $seller])
    </div>

    @foreach ($shop['services'] as ['booked' => $booked, 'from' => $from])
        @php($service = $booked->service)
        <div class="item service" wire:key="service-{{ $service->id }}">
            <a href="{{ $service->publicUrl() }}" tabindex="-1" aria-hidden="true">
                <img class="productimg" src="{{ \App\Support\ItemPhotoUrl::smallForItem($service) ?? asset('assets/customer/placeholder.svg') }}"
                    alt="" loading="lazy">
            </a>

            <div class="iteminfo">
                <h3><a href="{{ $service->publicUrl() }}">{{ $service->name }}</a></h3>
                <p>{{ $booked->duration()->exactLabel() }}</p>
                <button type="button" class="actionlink" aria-label="Remove {{ $service->name }}"
                    wire:click="removeService({{ $seller->id }}, {{ $service->id }})">Remove</button>
            </div>

            <div class="itemtotal">{{ $from ? 'From ' : '' }}{{ $booked->price()->format() }}</div>
        </div>
    @endforeach

    @if ($shop['note'] !== '')
        <p class="notice warn">{{ $shop['note'] }}</p>
    @endif

    <div class="vendorfoot">
        <button type="button" class="btn primary booknow" aria-label="Book Now at {{ $seller->store_name }}"
            wire:click="bookServices({{ $seller->id }})" wire:loading.attr="disabled"
            wire:target="bookServices({{ $seller->id }})">Book Now</button>
    </div>
</div>
