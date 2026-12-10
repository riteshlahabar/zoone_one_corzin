{{--
    Server-side pagination for /offers, in the design's vanilla CSS (the
    storefront loads no Bootstrap). WithPagination supplies the actions.

    Expects: $paginator
--}}
@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Offer pagination">
        <button type="button" class="pagebtn" wire:click="previousPage" wire:loading.attr="disabled"
            @disabled($paginator->onFirstPage())>&larr; Previous</button>
        <span class="pagecount">
            Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            &middot; {{ $paginator->total() }} {{ \Illuminate\Support\Str::plural('offer', $paginator->total()) }}
        </span>
        <button type="button" class="pagebtn" wire:click="nextPage" wire:loading.attr="disabled"
            @disabled(! $paginator->hasMorePages())>Next &rarr;</button>
    </nav>
@endif
