{{--
    The delivery address: the design's integrated address selector, with its
    "State" field dropped and its Flat / Street pair merged — `addresses` has
    one `address_line` column and no state column, and inventing either would
    be a field nothing reads.

    data-field="addressId" is what chrome.js scrolls to when the order is placed
    with nothing chosen.
--}}
<div class="panel ckcard" data-field="addressId">
    <div class="cardhead">
        <h2>Delivery address</h2>
        <span class="hint">
            {{ $checkout['anyDelivery'] ? 'One address for every store that delivers' : 'Not needed — you are collecting every order' }}
        </span>
    </div>

    @if (! $checkout['anyDelivery'])
        <div class="deliverynote">
            &check; You collect each order from its store. The address is shown with each store above.
        </div>
    @else
        <div class="addrsearch">
            <div class="field ckseek">
                <label class="sr-only" for="ck-address-search">Search saved addresses</label>
                <input id="ck-address-search" type="search"
                    wire:model.live.debounce.400ms="addressSearch"
                    placeholder="Search saved addresses by area, city or PIN code">
            </div>
            <button type="button" class="btn primary ckadd" wire:click="showAddressForm">
                &plus; Add new
            </button>
        </div>

        @forelse ($addresses as $address)
            <button type="button"
                class="address {{ (int) $address->id === (int) $addressId ? 'selected' : '' }}"
                wire:click="chooseAddress({{ $address->id }})"
                wire:key="address-{{ $address->id }}">
                <i class="radio"></i>
                <span class="checkout-address-body">
                    <strong>
                        {{ $address->label }}
                        @if ($address->is_default)
                            <span class="tag">DEFAULT</span>
                        @endif
                    </strong>
                    <span class="ckaddr">
                        {{ $address->contact_name }}<br>{{ $address->summary() }}
                    </span>
                    <small>{{ $address->contact_phone }}</small>
                </span>
            </button>
        @empty
            <p class="hint">
                @if ($addressCount === 0)
                    You have no saved addresses yet. Add one to continue.
                @else
                    No saved address matches that search.
                @endif
            </p>
        @endforelse

        @if ($addingAddress)
            @include('customer::checkout.address-form')
        @endif

        @if (Route::has('customer.account.addresses'))
            <p class="ckactions">
                <a class="textlink" href="{{ route('customer.account.addresses') }}">
                    Manage your address book &rarr;
                </a>
            </p>
        @endif

        @foreach ($checkout['stores'] as $store)
            @if ($store['type'] !== \App\Enums\DeliveryType::Pickup)
                <div class="deliverynote">
                    &check; {{ $store['cart']->seller->store_name }} delivers to
                    {{ app(\App\Support\CoverageSummary::class)->for($store['cart']->seller) }}. An address
                    outside that area is refused when the order is placed.
                </div>
            @endif
        @endforeach
    @endif
</div>
