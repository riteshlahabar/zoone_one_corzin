{{--
    The design's gallery: a thumbnail rail beside the main photo. `$photos`
    holds only safe URLs from App\Support\ItemPhotoUrl — http(s) or our own
    uploads on the public disk (cover first, then item_images by position),
    built by Concerns\BuildsDetailView. One photo draws no rail; none draws the
    neutral placeholder. Switching photos is client-side only (Alpine, bundled
    with Livewire) and wire:ignore keeps a re-render from resetting it. The key
    is the photo list: choosing a variation with its own photo leads the list
    with it, so the gallery is redrawn on that photo, and back again.
--}}
@php($shots = $photos === [] ? [asset('assets/customer/placeholder.svg')] : $photos)

<div class="gallery @if (count($shots) > 1) has-thumbs @endif" wire:ignore
    wire:key="gallery-{{ md5(implode('|', $shots)) }}"
    x-data="{ shots: @js($shots), active: 0 }">
    @if (count($shots) > 1)
        <div class="thumbs" role="tablist" aria-label="Product photos">
            @foreach ($shots as $index => $shot)
                <button type="button" class="thumb" role="tab"
                    :class="{ 'active': active === {{ $index }} }"
                    :aria-selected="active === {{ $index }}"
                    @click="active = {{ $index }}"
                    aria-label="Photo {{ $index + 1 }} of {{ count($shots) }}">
                    <img src="{{ $shot }}" alt="" loading="lazy">
                </button>
            @endforeach
        </div>
    @endif

    <div class="main-photo">
        <img src="{{ $shots[0] }}" :src="shots[active]" alt="{{ $item->name }}">
        @if ($photos !== [])
            <span class="zoom-note">Hover to explore image</span>
        @endif
    </div>
</div>
