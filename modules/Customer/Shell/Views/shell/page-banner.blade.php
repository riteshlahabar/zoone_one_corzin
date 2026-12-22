{{-- A landing page's top banner, from Admin → Page Banners, inside `.hero.has-page-banner`
     (first; on Categories after the breadcrumb). The picture is shown clean: no words,
     shade or art over it. Its box has the recommended proportions, so nothing moves when
     it arrives. Only the page's own search bar (`.hero-copy`, after this partial) goes on
     it; where the bar would cover too much of the picture, it sits just below.
     Expects $pageBanner (PageBannerComposer) and $heading, the page's one h1. --}}
<h1 class="sr-only">{{ $heading }}</h1>
<picture @class(['page-banner', 'own-mobile' => $pageBanner['own_mobile']])>
    @if ($pageBanner['mobile_src'])
        <source media="(max-width: 720px)" srcset="{{ $pageBanner['mobile_src'] }}">
    @endif
    <img src="{{ $pageBanner['src'] }}" alt="" fetchpriority="high" decoding="async">
</picture>

@push('styles')
    {{-- The page's id in front, so these win over each page's own hero CSS. --}}
    @php($hero = ':is(#top,#storeDirectory,#nearbyPlaces,#serviceDirectory,#offersDeals) .hero.has-page-banner')
    <style>
        .page-banner{display:block;aspect-ratio:1920/540;overflow:hidden;border-radius:28px;background:var(--purple-soft)}
        .page-banner img{display:block;width:100%;height:100%;object-fit:cover}
        #top .page-banner{border-radius:0}

        /* The hero gives up its own colours, art and height: the picture is the hero. */
        {{ $hero }}{display:block;position:relative;min-height:0;padding:0;border-radius:0;overflow:visible;background:none;box-shadow:none}
        {{ $hero }}:after{display:none}
        {{ $hero }} .hero-copy{max-width:none;margin-top:14px}
        {{ $hero }} :is(.herofield,.searchbar){max-width:none}

        @media(max-width:720px){
            .page-banner{border-radius:var(--radius)}
            .page-banner.own-mobile{aspect-ratio:1}
            {{ $hero }} .own-mobile~.hero-copy{position:absolute;left:14px;right:14px;bottom:14px;margin:0}
            {{ $hero }} .own-mobile~.hero-copy .searchbar{flex-wrap:nowrap}
            {{ $hero }} .own-mobile~.hero-copy .searchbar input{flex:1 1 0}
            {{ $hero }} .own-mobile~.hero-copy .searchbar button{flex:0 0 auto;padding:11px 14px;font-size:13px;white-space:nowrap}
            {{ $hero }} .own-mobile~.hero-copy .field-error{position:absolute;left:0;bottom:calc(100% + 8px);margin:0;padding:8px 12px;border-radius:10px;background:var(--white);box-shadow:var(--shadow-sm)}
        }
        /* From this width the bar fits in the lowest quarter of the picture; its error goes beside it. */
        @media(min-width:1200px){
            {{ $hero }} .hero-copy{position:absolute;left:52px;bottom:14px;width:540px;margin:0}
            {{ $hero }} .field-error{position:absolute;left:calc(100% + 12px);top:50%;transform:translateY(-50%);width:max-content;max-width:340px;margin:0;padding:8px 12px;border-radius:10px;background:var(--white);box-shadow:var(--shadow-sm)}
        }
    </style>
@endpush
