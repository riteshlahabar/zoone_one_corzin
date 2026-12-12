{{-- One hero image frame. $banner comes from HeroBannerComposer (null = neutral placeholder).
     Phones get the banner's mobile image when it has one, else the desktop image. --}}
<div class="hero-image-frame">
    @if ($banner === null)
        <img src="{{ asset('assets/customer/placeholder.svg') }}" alt="{{ $fallbackAlt }}">
    @else
        @if ($banner['href'] !== null)
            <a class="hero-banner-link" href="{{ $banner['href'] }}"
                @if ($banner['external']) target="_blank" rel="noopener noreferrer" @endif>
        @endif
        <picture>
            @if ($banner['mobile_src'])
                <source media="(max-width: 767.98px)" srcset="{{ $banner['mobile_src'] }}">
            @endif
            <img src="{{ $banner['src'] }}" alt="{{ $fallbackAlt }}">
        </picture>
        @if ($banner['href'] !== null)
            </a>
        @endif
    @endif
</div>
