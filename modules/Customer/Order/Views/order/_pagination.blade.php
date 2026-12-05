{{--
    Server-side pagination for the order card grid.

    Hand-rolled on purpose: Laravel's bundled paginator views are Tailwind and
    Bootstrap, and the storefront is neither — it is the design's own vanilla
    CSS. The buttons call Livewire's WithPagination methods, so the page is a
    fresh LIMIT/OFFSET query against the customer-scoped builder; no screen ever
    holds more than one page of orders in memory.

    Expects: $orders (LengthAwarePaginator)
--}}
@if ($orders->hasPages())
    <nav class="pager" role="navigation" aria-label="Order history pages">
        <button type="button" class="btn light" wire:click="previousPage" wire:loading.attr="disabled"
            @disabled($orders->onFirstPage())>&larr; Newer</button>

        <span class="pagecount">
            Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}
            &middot; {{ $orders->total() }} {{ Str::plural('order', $orders->total()) }}
        </span>

        <button type="button" class="btn light" wire:click="nextPage" wire:loading.attr="disabled"
            @disabled(! $orders->hasMorePages())>Older &rarr;</button>
    </nav>
@endif
