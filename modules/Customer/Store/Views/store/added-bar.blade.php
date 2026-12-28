{{--
    The bar at the bottom of /stores/{id} while services are added: how many,
    how long, how much, and one Book Now for all. Expects: $added, from
    AddsServicesFromCards::addedServices(), or null for no bar. The outer
    element is always there, so a screen reader hears the bar come and change.
--}}
<div aria-live="polite" wire:key="added-bar">
    @if ($added !== null)
        @php($count = count($added['ids']))
        <div class="addedbar">
            <div class="wrap">
                @if ($added['note'] !== '')
                    <p class="addednote">{{ $added['note'] }}</p>
                @endif
                <div class="addedrow">
                    <span><b>{{ $count }} {{ \Illuminate\Support\Str::plural('service', $count) }}</b> &middot; {{ $added['bundle']->duration()->exactLabel() }} &middot;
                        <b>{{ $added['from'] ? 'From ' : '' }}{{ $added['bundle']->price()->format() }}</b></span>
                    <button type="button" class="btn primary" aria-label="Book Now, {{ $count }} added {{ \Illuminate\Support\Str::plural('service', $count) }}"
                        wire:click="bookAdded" wire:loading.attr="disabled" wire:target="bookAdded">Book Now</button>
                </div>
            </div>
        </div>
    @endif
</div>
