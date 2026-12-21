<div class="card sd-section">
    <div class="card-header pb-0">
        <h5 class="mb-0">
            <i class="fa-solid fa-triangle-exclamation me-2 font-warning" aria-hidden="true"></i>Low / out of stock
        </h5>
        <a href="{{ route('seller.item.stock') }}" class="f-12 f-w-600" wire:navigate>
            Stock &amp; price <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
        </a>
    </div>
    <div class="card-body pt-2">
        @forelse ($lowStock as $item)
            <div class="sd-stock-row" wire:key="low-{{ $item->id }}">
                <div class="min-w-0">
                    @sellerMay('seller.item.edit')
                        <a href="{{ route('seller.item.edit', $item->parent_item_id ?? $item->id) }}" class="f-w-600 d-block text-truncate" wire:navigate>
                            {{ $item->name }}
                        </a>
                    @else
                        <span class="f-w-600 d-block text-truncate">{{ $item->name }}</span>
                    @endsellerMay
                    <span class="f-12 f-light">{{ $item->unit_label }}</span>
                </div>
                @if ($item->stock_qty < 1)
                    <span class="badge badge-light-danger flex-none">Out of stock</span>
                @else
                    <span class="badge badge-light-warning flex-none">{{ $item->stock_qty }} left</span>
                @endif
            </div>
        @empty
            <p class="mb-0 mt-2 f-light">
                <i class="fa-solid fa-circle-check font-success me-1" aria-hidden="true"></i>
                No counted item is at {{ $lowStockAt }} units or fewer.
            </p>
        @endforelse
    </div>
</div>
