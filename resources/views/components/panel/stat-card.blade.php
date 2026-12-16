{{-- One summary figure, for both panels. The only stat card: styles live in
     public/assets/css/zooneone-panel.css. Put several inside <div class="statgrid">.

     label, value: the text shown. icon: a Font Awesome solid name (fa-wallet).
     tone: primary|info|success|warning|danger|pink|secondary|dark. Colour only
     repeats what the label says, it never carries meaning alone.
     hint: a small line under the figure. href: makes the whole card a link.
     A wire:click attribute makes it a button. The slot holds a badge or button. --}}
@props(['label', 'value', 'icon', 'tone' => 'primary', 'hint' => null, 'href' => null])
@php
    $tag = $href ? 'a' : ($attributes->has('wire:click') ? 'button' : 'div');
    // Long amounts step down a size instead of being cut or broken mid-figure.
    $length = mb_strlen(trim((string) $value));
    $size = $length > 16 ? 'is-longer' : ($length > 13 ? 'is-long' : '');
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif @if ($tag === 'button') type="button" @endif
    {{ $attributes->class(['card', 'statcard', 'tone-'.$tone]) }} data-stat-card>
    <span class="staticon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
    <span class="statbody">
        <span class="statlabel">{{ $label }}</span>
        <span class="statvalue {{ $size }}">{{ $value }}</span>
        @if (filled($hint))
            <span class="stathint">{{ $hint }}</span>
        @endif
    </span>
    @if ($slot->isNotEmpty())
        <span class="statside">{{ $slot }}</span>
    @endif
</{{ $tag }}>
