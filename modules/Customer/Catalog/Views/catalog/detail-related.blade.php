{{--
    "You may also like" — the same category, from publicly listed rows only, so
    the strip can never link to something /i/{id} would 404 on. The section is
    dropped entirely when there is nothing to show rather than padded out.
--}}
@if ($related->isNotEmpty())
    <section class="related">
        <div class="wrap">
            <h2>You may also like</h2>
            <p>More from {{ $category?->name ?? 'this category' }} at local stores.</p>

            <div class="related-grid">
                @foreach ($related as $other)
                    <a class="related-card" href="{{ route('customer.item', ['id' => $other->id]) }}">
                        <img src="{{ $imageUrl($other->image_path) }}" alt="{{ $other->name }}">
                        <b>{{ $other->name }}</b>
                        <span class="price">{{ $other->price()->format() }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
