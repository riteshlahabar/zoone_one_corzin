{{--
    The storefront landing page — `customer::home.storefront`.

    One root element, as Livewire requires. The shell supplies <!DOCTYPE>,
    <head>, the announcement bar, the header and the footer; nothing of that
    appears here.

    Sections are partials because each one owns its own markup AND its own
    `@push('styles')` block, which keeps every file well inside the 300-line
    rule and means a change to the hero cannot touch the store grid's CSS.
    The shell's shared primitives (section, .softsection, .sectionhead,
    .kicker, .textlink, .price, .rating, .qicon, .btn) are reused, never
    redefined.
--}}
<main id="home">
    @include('customer::home._hero')
    @include('customer::home._quick')
    @include('customer::home._categories')
    @include('customer::home._offers')
    @include('customer::home._products')
    @include('customer::home._services')
    @include('customer::home._nearby')
    @include('customer::home._stores')
    @include('customer::home._testimonials')
    @include('customer::home._seller-banner')
</main>
