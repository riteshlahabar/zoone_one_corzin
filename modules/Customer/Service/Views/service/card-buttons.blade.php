{{--
    Add and Book Now of a service on a page that is not its shop's own: Add
    opens the shop's page with the service added, Book Now books this one
    only. Request Quote alone for a service priced on quotation, which is
    always booked on its own.

    Expects: $look (the page's own button class), $itemId, $name, $url and
    $quote. Only for a service whose booking can start. The screen uses
    Service\Livewire\Concerns\AddsServicesAtTheirShop, and its css includes
    cart.card-button-css: the two stand as Add and Buy Now do on a product.

    A new tab (Ctrl or middle click) opens the link itself.
--}}
@if ($quote)
    <a class="{{ $look }}" href="{{ $url }}" wire:navigate>Request Quote</a>
@else
    <div class="cardbtns" wire:key="svcbtns-{{ $itemId }}" x-data>
        <div class="cardqty">
            <button type="button" class="{{ $look }}" aria-label="Add {{ $name }}"
                wire:click="addServiceAtShop({{ $itemId }})"
                wire:loading.attr="disabled" wire:target="addServiceAtShop({{ $itemId }})">Add</button>
        </div>
        <a class="{{ $look }} cardbuy" href="{{ $url }}" aria-label="Book Now {{ $name }}"
            x-on:click="if (! ($event.ctrlKey || $event.metaKey || $event.shiftKey)) { $event.preventDefault(); $wire.bookServiceAlone({{ $itemId }}) }"
            wire:loading.class="is-busy" wire:target="bookServiceAlone({{ $itemId }})">Book Now</a>
    </div>
@endif
