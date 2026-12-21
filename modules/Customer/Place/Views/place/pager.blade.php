{{--
    Server-side pagination for the two place screens.

    Laravel's own links() markup is Bootstrap 5 (AppServiceProvider sets it for
    the Cuba panels) and the storefront loads no Bootstrap, so the pager is
    rendered from the paginator's own API in the design's vanilla CSS instead.
    WithPagination supplies previousPage() / nextPage(). Each also goes back to
    the top of the results, or the customer is left at the foot of the new page.

    Expects: $paginator, $noun
--}}
@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="{{ ucfirst($noun) }} pagination">
        <button type="button" class="pagebtn" wire:click="previousPage" x-on:click="$el.closest('.results').scrollIntoView()" wire:loading.attr="disabled"
            @disabled($paginator->onFirstPage())>
            &larr; Previous
        </button>

        <span class="pagecount">
            Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            &middot; {{ $paginator->total() }} {{ \Illuminate\Support\Str::plural($noun, $paginator->total()) }}
        </span>

        <button type="button" class="pagebtn" wire:click="nextPage" x-on:click="$el.closest('.results').scrollIntoView()" wire:loading.attr="disabled"
            @disabled(! $paginator->hasMorePages())>
            Next &rarr;
        </button>
    </nav>
@endif
