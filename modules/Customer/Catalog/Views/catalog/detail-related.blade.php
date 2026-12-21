{{--
    One strip of item cards under the product: "More from {store}" or "You may
    also like". `$strip` comes from publicly listed rows only (the store shelf
    or relatedPubliclyListed), so no card can link to something /i/{id} would
    404 on. The section is dropped when there is nothing to show.
--}}
@if ($strip->isNotEmpty())
    <section class="related">
        <div class="wrap">
            <div class="related-head">
                <div>
                    <h2>{{ $heading }}</h2>
                    <p>{{ $intro }}</p>
                </div>
                @if ($moreUrl)
                    <a class="related-more" href="{{ $moreUrl }}">View all &#8599;</a>
                @endif
            </div>

            <div class="related-grid">
                @foreach ($strip as $other)
                    <a class="related-card" href="{{ $other->publicUrl() }}"
                        wire:key="strip-{{ $other->id }}">
                        <img src="{{ \App\Support\ItemPhotoUrl::small($other->image_path) ?? $placeholder }}" alt="{{ $other->name }}" loading="lazy">
                        <b>@include('customer::catalog.food-dot', ['foodType' => $other->foodType()]) {{ $other->name }}</b>
                        @include('customer::catalog.price-tag', ['tag' => \App\Support\PriceTag::for($other)])
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
