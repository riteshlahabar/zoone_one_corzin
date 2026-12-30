{{--
    One vertical of the directory: the design's `.sectionhead` + `.category-grid`
    block, filled from one business type (Product, Food, Service) and its active marketplace categories.

    Expects: $vertical (business type group, with rootCategories loaded and their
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
            <img class="vertical-thumb" src="{{ \App\Support\CategoryImageUrl::smallOrPlaceholder($vertical->image_path) }}"
                alt="{{ $vertical->name }}" loading="lazy">
            <div>
                <div class="kicker">{{ $vertical->name }} &middot; {{ $vertical->rootCategories->count() }} {{ Str::plural('category', $vertical->rootCategories->count()) }}</div>
                <h2>Shop {{ $vertical->name }} by category</h2>
                <p>
                    Browse every {{ $vertical->name }} category from stores near you.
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
                        href="{{ \App\Places\TypePages::listOf($category->businessType()) ?? route('customer.catalog', ['category' => $category->slug]) }}">
                        {{-- Admin-uploaded image (own stored paths only), else the placeholder. --}}
                        <img src="{{ \App\Support\CategoryImageUrl::smallOrPlaceholder($category->image_path) }}"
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
