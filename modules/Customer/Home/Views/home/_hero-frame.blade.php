{{-- One hero image frame. $banner comes from HeroBannerComposer (null = neutral placeholder). --}}
<div class="hero-image-frame">
    @if ($banner === null)
        <img src="{{ asset('assets/customer/placeholder.svg') }}" alt="{{ $fallbackAlt }}">
    @elseif ($banner['href'] !== null)
        <a class="hero-banner-link" href="{{ $banner['href'] }}"
            @if ($banner['external']) target="_blank" rel="noopener noreferrer" @endif>
            <img src="{{ $banner['src'] }}" alt="{{ $banner['alt'] ?? $fallbackAlt }}">
        </a>
    @else
        <img src="{{ $banner['src'] }}" alt="{{ $banner['alt'] ?? $fallbackAlt }}">
    @endif
</div>
