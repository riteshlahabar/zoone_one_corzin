{{-- The image behind a landing page's hero, from Admin → Page Banners. Included
     first inside `.hero.has-page-banner`. It sits behind the content, which still sets
     the hero's height, so nothing moves when the picture arrives.
     Decorative, so its alt is empty. Expects $pageBanner (PageBannerComposer). --}}
<picture class="page-banner">
    @if ($pageBanner['mobile_src'])
        <source media="(max-width: 720px)" srcset="{{ $pageBanner['mobile_src'] }}">
    @endif
    <img src="{{ $pageBanner['src'] }}" alt="" fetchpriority="high" decoding="async">
</picture>

@push('styles')
    <style>
        /* The colour under the picture keeps white text readable while it loads. The shade stays
           dark as far as the words reach (the copy column, or half of a wide screen), then clears. */
        .page-banner{--words:min(100%,max(640px,calc(50% + 10px)));position:absolute;inset:0;z-index:0;overflow:hidden;pointer-events:none;background:linear-gradient(112deg,var(--navy) 0%,#2C1D73 65%,#4A2695 100%)}
        .page-banner img{display:block;width:100%;height:100%;object-fit:cover}
        .page-banner:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(17,20,72,.93) 0,rgba(24,20,82,.79) var(--words),rgba(28,22,90,.62) calc(var(--words) + 6%),rgba(34,25,100,.36) calc(var(--words) + 14%),rgba(44,29,115,.16) calc(var(--words) + 26%),rgba(44,29,115,.1))}

        :is(#top,#storeDirectory,#nearbyPlaces,#serviceDirectory,#offersDeals) .has-page-banner{position:relative;overflow:hidden}
        :is(#storeDirectory,#nearbyPlaces,#serviceDirectory,#offersDeals) .has-page-banner:after{display:none}

        /* Categories is a light hero with navy words: they turn white over the picture. */
        #top .has-page-banner>.wrap{position:relative;z-index:1}
        #top .has-page-banner :is(h1,.breadcrumb,.breadcrumb a){color:var(--white)}
        #top .has-page-banner h1 span{color:#FFB14D}
        #top .has-page-banner p{color:#D8D9EB}
        #top .has-page-banner .hero-grid{min-height:240px}

        @media(max-width:720px){
            .page-banner:after{background:linear-gradient(180deg,rgba(17,20,72,.79) 0,rgba(24,20,82,.7) 88%,rgba(24,20,82,.5) 100%)}
            #top .has-page-banner .hero-grid{min-height:0}
        }
    </style>
@endpush
