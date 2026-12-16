{{-- A card that opens another screen: icon, title and one line about it.
     Used by the settings map and the report catalogue. --}}
@props(['title', 'about', 'icon', 'href', 'tone' => 'primary'])
<a href="{{ $href }}" {{ $attributes->class(['card', 'linkcard', 'tone-'.$tone]) }} wire:navigate>
    <span class="staticon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
    <span class="statbody">
        <span class="linktitle">{{ $title }}</span>
        <span class="stathint">{{ $about }}</span>
    </span>
</a>
