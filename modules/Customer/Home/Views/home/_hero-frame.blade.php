{{-- One hero image frame. $banner comes from HeroBannerComposer (null = neutral placeholder).
     Phones get the banner's mobile image when it has one, else the desktop image, either as
     its small copy. A desktop screen takes the copy too where the 565px frame needs no more.
     The hidden slides' pictures come after the first one, which is the largest thing a phone paints. --}}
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
            <img src="{{ $banner['src'] }}"
                @if ($banner['small_src']) srcset="{{ $banner['small_src'] }} 960w, {{ $banner['src'] }} 1920w" sizes="(max-width: 900px) 100vw, 565px" @endif
                alt="{{ $fallbackAlt }}" @if ($banner['first']) fetchpriority="high" @else loading="lazy" fetchpriority="low" @endif>
        </picture>
        @if ($banner['href'] !== null)
            </a>
        @endif
    @endif
</div>
