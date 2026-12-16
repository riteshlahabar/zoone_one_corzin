{{-- Requirements 3.3 and 3.5: the subcategories under the chosen category. Read-only. --}}
@php
    $chosen = (int) ($this->form['category_id'] ?? 0);
    $name = $chosen > 0 ? \App\Models\Category::query()->whereKey($chosen)->value('name') : null;
@endphp
<div data-create-subcategories>
    @if ($name !== null)
        <p class="mb-0"><strong>{{ $name }}</strong>: <span class="f-light">{{ implode(', ', app(\App\Repositories\Contracts\CatalogRepositoryContract::class)->subcategoryOptions($chosen)) ?: 'no subcategories yet — ZooneOne adds them' }}</span></p>
    @else
        <p class="mb-0 f-light">Choose a category to see its subcategories.</p>
    @endif
</div>
