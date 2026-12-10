{{-- Field::view('current_images', …) on StoreStorefrontForm: what customers see now. --}}
@php($store = app(\Modules\Seller\Shell\CurrentStore::class)->orFail())
<div class="d-flex gap-4 flex-wrap align-items-start">
    <div>
        <p class="f-light f-12 mb-1">Logo</p>
        @if ($store->logoUrl())
            <img src="{{ $store->logoUrl() }}" alt="Current logo" class="rounded border" width="96" height="96"
                style="object-fit:cover">
        @else
            <span class="badge badge-light-secondary">No logo yet</span>
        @endif
    </div>
    <div>
        <p class="f-light f-12 mb-1">Cover</p>
        @if ($store->coverUrl())
            <img src="{{ $store->coverUrl() }}" alt="Current cover" class="rounded border" width="288" height="96"
                style="object-fit:cover">
        @else
            <span class="badge badge-light-secondary">No cover yet — a placeholder photo is shown</span>
        @endif
    </div>
</div>
