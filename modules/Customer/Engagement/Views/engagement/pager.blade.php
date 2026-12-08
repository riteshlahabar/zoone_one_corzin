{{-- Previous / next for a server-side page. Expects: $paginator, $pageName (optional) --}}
@php($pageName = $pageName ?? 'page')
@if ($paginator->hasPages())
    <nav class="eg-pager" aria-label="Pages">
        <span>Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
        <span>
            @unless ($paginator->onFirstPage())
                <button type="button" class="btn light" wire:click="previousPage('{{ $pageName }}')">&larr; Previous</button>
            @endunless
            @if ($paginator->hasMorePages())
                <button type="button" class="btn light" wire:click="nextPage('{{ $pageName }}')">Next &rarr;</button>
            @endif
        </span>
    </nav>
@endif
