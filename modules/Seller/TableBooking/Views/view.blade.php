{{-- Table Bookings → Table view: today's slots of every table above, the tables
     as they are now below. Expects $day (TableDay). It polls, so a new booking and
     the running slot show without a refresh. --}}
<div class="container-fluid" wire:poll.15s>
    @if ($day->tables->isEmpty())
        <div class="card">
            <div class="card-body panel-empty">
                <p class="mb-3">No tables yet. Add your tables to see them here.</p>
                <a class="btn btn-primary" href="{{ route('seller.table-booking.tables.create') }}" wire:navigate>Add table</a>
            </div>
        </div>
    @else
        @include('seller-tablebooking::view.today')
        @include('seller-tablebooking::view.tables')
    @endif

    <div class="tview-toast" role="status" aria-live="polite" wire:ignore
        x-data="{ text: '', failed: false, shown: false, timer: null }"
        x-on:table-view-said.window="
            text = $event.detail.text; failed = $event.detail.failed; shown = true;
            clearTimeout(timer); timer = setTimeout(() => shown = false, failed ? 7000 : 3500);
            setTimeout(() => document.activeElement === document.body && document.getElementById($event.detail.focus)?.focus({ preventScroll: true }), 60);"
        :class="{ 'is-shown': shown, 'is-failed': failed }" x-text="text"></div>

    @include('seller-tablebooking::view.styles')
</div>
