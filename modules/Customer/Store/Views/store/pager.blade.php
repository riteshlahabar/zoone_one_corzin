{{--
    Server-side pagination for the two store screens.

    Laravel's own links() markup is Bootstrap 5 (AppServiceProvider sets it for
    the Cuba panels) and the storefront loads no Bootstrap, so the pager is
    rendered from the paginator's own API in the design's vanilla CSS instead.
    WithPagination supplies previousPage() / nextPage().

    Expects: $paginator, $noun
--}}
@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="{{ ucfirst($noun) }} pagination">
        <button type="button" class="pagebtn" wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled"
            @disabled($paginator->onFirstPage())>
            &larr; Previous
        </button>

        <span class="pagecount">
            Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            &middot; {{ $paginator->total() }} {{ \Illuminate\Support\Str::plural($noun, $paginator->total()) }}
        </span>

        <button type="button" class="pagebtn" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled"
            @disabled(! $paginator->hasMorePages())>
            Next &rarr;
        </button>
    </nav>
@endif
