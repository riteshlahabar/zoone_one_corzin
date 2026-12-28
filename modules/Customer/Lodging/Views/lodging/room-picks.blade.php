{{-- The available rooms of one type, each with its own photos. One room asked for: a press books it.
     More: they are picked one by one, and Book now goes on once the count is right.
     Expects: $found (FreeRoomType), $picks (ids of the rooms picked). CSS: picks-css --}}
@php
    $type = $found->type;
    $several = $found->rooms > 1;
    $mine = $found->available->whereIn('id', $picks)->count();
    $field = 'picked.'.$type->id;
@endphp
<div class="picks">
    <ul>
        @foreach ($found->available as $one)
            @php($on = in_array((int) $one->id, $picks, true))
            @php($press = ($on ? 'unpick' : 'pick')."('{$one->id}')")
            <li wire:key="pick-{{ $one->id }}" @class(['on' => $on])>
                @include('customer::lodging.photos', ['photos' => $type->photosFor($one), 'title' => $one->title()])
                <h4>{{ $one->title() }}</h4>
                @if ($several)
                    <button type="button" @class(['btn', 'primary' => $on, 'ghost' => ! $on]) aria-pressed="{{ $on ? 'true' : 'false' }}"
                        wire:click="{{ $press }}" wire:loading.attr="disabled" wire:target="{{ $press }}"
                        aria-label="Pick {{ $one->title() }}, {{ $type->name }}">@if ($on)&check; Picked @else Pick @endif</button>
                @else
                    <button type="button" class="btn primary" wire:click="choose('{{ $type->id }}', '{{ $one->id }}')" wire:loading.attr="disabled"
                        aria-label="Book {{ $one->title() }}, {{ $type->name }}">Book now</button>
                @endif
            </li>
        @endforeach
    </ul>
    @if ($several)
        <div @class(['pickbar', 'enough' => $mine === $found->rooms]) data-field="{{ $field }}">
            <b role="status">{{ $mine }} of {{ $found->rooms }} rooms picked</b>
            <button type="button" class="btn primary" wire:click="choose('{{ $type->id }}')" wire:loading.attr="disabled" aria-label="Book {{ $type->name }}">Book now</button>
            @error($field)<span class="field-error" role="alert">{{ $message }}</span>@enderror
        </div>
    @endif
</div>
