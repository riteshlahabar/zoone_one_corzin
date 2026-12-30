{{-- The photos of one room, cover first, or those that stand for a room type: swipe them, or use the arrows.
     Expects: $photos (stored paths), $title (what they show). CSS: photos-css --}}
@php($photos = array_values(array_filter(array_map(\App\Support\ItemPhotoUrl::small(...), $photos))))
<div class="ldg-shots" x-data="{ slide(step) {
    const strip = $refs.strip, last = strip.scrollWidth - strip.clientWidth, to = strip.scrollLeft + step * strip.clientWidth;
    strip.scrollTo({ left: to > last + 4 ? 0 : (to < -4 ? last : to), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
} }">
    <div class="ldg-strip" x-ref="strip" @if (count($photos) > 1) tabindex="0" role="group" aria-label="Photos of {{ $title }}" @endif>
        @forelse ($photos as $photo)
            <img src="{{ $photo }}" alt="{{ $title }}, photo {{ $loop->iteration }}" loading="lazy">
        @empty
            <img src="{{ asset('assets/customer/placeholder.svg') }}" alt="">
        @endforelse
    </div>
    @if (count($photos) > 1)
        <button type="button" class="ldg-prev" x-on:click="slide(-1)" aria-label="Previous photo of {{ $title }}">&lsaquo;</button>
        <button type="button" class="ldg-next" x-on:click="slide(1)" aria-label="Next photo of {{ $title }}">&rsaquo;</button>
    @endif
</div>
