{{--
    Server-side pagination in the design's own `.pagination` buttons.

    Laravel's bundled pagination views are Bootstrap or Tailwind markup, and the
    storefront is neither — so the paginator is rendered here instead, driven by
    Livewire\WithPagination's gotoPage / previousPage / nextPage.
--}}
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Product pages">
        <button type="button" aria-label="Previous page" wire:click="previousPage"
            @disabled($paginator->onFirstPage())>&lsaquo;</button>

        @foreach ($elements as $element)
            @if (is_string($element))
                <button type="button" disabled aria-hidden="true">{{ $element }}</button>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <button type="button"
                        class="{{ $page == $paginator->currentPage() ? 'active' : '' }}"
                        aria-label="Page {{ $page }}"
                        @if ($page == $paginator->currentPage()) aria-current="page" @endif
                        wire:click="gotoPage({{ $page }})">{{ $page }}</button>
                @endforeach
            @endif
        @endforeach

        <button type="button" aria-label="Next page" wire:click="nextPage"
            @disabled(! $paginator->hasMorePages())>&rsaquo;</button>
    </nav>
@endif
