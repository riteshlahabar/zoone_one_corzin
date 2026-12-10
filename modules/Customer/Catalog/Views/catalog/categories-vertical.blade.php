{{--
    One vertical of the directory: the design's `.sectionhead` + `.category-grid`
    block, filled from a `SuperCategory` row and its active root categories.

    Expects: $vertical (SuperCategory, with rootCategories loaded and their
    children counted) and $soft (bool — alternating background, the design's
    `.section.soft`).

    The kicker, the minimum-order line and the prescription note are real
    columns on the vertical, formatted through App\Support\Money. Nothing here
    is invented copy.
--}}
<section id="vertical-{{ $vertical->slug }}" @class(['softsection' => $soft])>
    <div class="wrap">
        <div class="sectionhead">
            <div class="vertical-head">
            <img class="vertical-thumb" src="{{ \App\Support\CategoryImageUrl::orPlaceholder($vertical->image_path) }}"
                alt="{{ $vertical->name }}" loading="lazy">
            <div>
                <div class="kicker">{{ $vertical->name }} &middot; {{ $vertical->rootCategories->count() }} {{ Str::plural('category', $vertical->rootCategories->count()) }}</div>
                <h2>Shop {{ $vertical->name }} by category</h2>
                <p>
                    Browse every {{ $vertical->name }} category from stores near you.
                    @if (! $vertical->minOrder()->isZero())
                        Minimum order {{ $vertical->minOrder()->format() }}.
                    @endif
                    @if ($vertical->requires_prescription)
                        A valid prescription is needed at checkout.
                    @endif
                    @if ($vertical->allows_subscription)
                        Repeat deliveries can be scheduled.
                    @endif
                </p>
            </div>
            </div>
        </div>

        @if ($vertical->rootCategories->isEmpty())
            <p class="cat-note">No {{ $vertical->name }} categories are published yet.</p>
        @else
            <div class="category-grid">
                @foreach ($vertical->rootCategories as $category)
                    <a class="cat-card tone-{{ $loop->index % 3 }}"
                        href="{{ route('customer.catalog', ['category' => $category->slug]) }}">
                        {{-- Admin-uploaded image (own stored paths only), else the placeholder. --}}
                        <img src="{{ \App\Support\CategoryImageUrl::orPlaceholder($category->image_path) }}"
                            alt="{{ $category->name }}" loading="lazy">

                        <div class="cat-info">
                            <small>{{ $vertical->name }}</small>
                            <h3>{{ $category->name }}</h3>
                            <p>
                                @if ($category->children_count > 0)
                                    {{ $category->children_count }} {{ Str::plural('sub-category', $category->children_count) }}
                                @else
                                    Browse {{ $vertical->name }}
                                @endif
                            </p>
                            <b aria-hidden="true">&#8599;</b>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
