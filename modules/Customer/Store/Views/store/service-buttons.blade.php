{{--
    Add and Book Now on a service card of /stores/{id}. Add becomes Added ✓,
    and pressing that takes the service out again. Book Now books this one only.

    Expects: $itemId, $name, $url and $added. The screen uses
    Store\Livewire\Concerns\AddsServicesFromCards.

    A second tap within 600 ms is the end of a double tap, not a wish to take
    the service out. A new tab (Ctrl or middle click) opens the link itself.
--}}
<div class="svcbtns" wire:key="svcbtns-{{ $itemId }}" x-data="{ last: -1000 }">
    <button type="button" @class(['smallbtn', 'svcadd', 'is-added' => $added])
        aria-pressed="{{ $added ? 'true' : 'false' }}" aria-label="{{ $added ? 'Added' : 'Add' }} {{ $name }}"
        @if ($added) title="Press again to remove" @endif
        x-on:click="if ($event.timeStamp - last > 600) { last = $event.timeStamp; $el.getAttribute('aria-pressed') === 'true' ? $wire.dropService({{ $itemId }}) : $wire.addService({{ $itemId }}) }"
        wire:loading.class="is-busy" wire:target="addService({{ $itemId }}), dropService({{ $itemId }})">{{ $added ? 'Added ✓' : 'Add' }}</button>
    <a class="smallbtn" href="{{ $url }}"
        x-on:click="if (! ($event.ctrlKey || $event.metaKey || $event.shiftKey)) { $event.preventDefault(); $wire.bookOnly({{ $itemId }}) }"
        wire:loading.class="is-busy" wire:target="bookOnly({{ $itemId }})">Book Now</a>
</div>
