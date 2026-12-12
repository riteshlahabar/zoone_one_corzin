{{-- Requirements 3.3 and 3.5: the subcategories under each chosen category. Read-only. --}}
@php
    $catalog = app(\App\Repositories\Contracts\CatalogRepositoryContract::class);
    $chosen = array_values(array_unique(array_filter(array_map('intval', [($this->form['category_id'] ?? 0), ...((array) ($this->form['extra_category_ids'] ?? []))]))));
    $names = \App\Models\Category::query()->whereIn('id', $chosen)->pluck('name', 'id');
@endphp
<div data-create-subcategories>
    @forelse ($chosen as $id)
        <p class="mb-1"><strong>{{ $names[$id] ?? '' }}</strong>: <span class="f-light">{{ implode(', ', $catalog->subcategoryOptions($id)) ?: 'no subcategories yet — ZooneOne adds them' }}</span></p>
    @empty
        <p class="mb-0 f-light">Choose a category to see its subcategories.</p>
    @endforelse
</div>
