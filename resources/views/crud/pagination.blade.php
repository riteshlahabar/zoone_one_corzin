{{-- Server-side pagination summary plus Laravel's Bootstrap 5 links. --}}
@if ($rows->total() > 0)
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
        <p class="mb-0 f-light f-12">
            Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }}
        </p>
        <div>
            {{ $rows->onEachSide(1)->links() }}
        </div>
    </div>
@endif
