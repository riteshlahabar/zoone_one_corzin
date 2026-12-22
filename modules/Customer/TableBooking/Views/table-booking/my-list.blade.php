{{-- Nested in #myBookings, whose page CSS draws the cards. Expects: $rows --}}
<div>
    @if ($rows->total() > 0)
        <section class="panel" style="margin-bottom:18px" data-table-bookings>
            <h2 style="font-size:17px;color:var(--navy);margin:0 0 14px">Table bookings</h2>
            @foreach ($rows as $booking)
                <article class="booking" wire:key="table-booking-{{ $booking->id }}">
                    <div class="btop"><div class="id">BOOKING ID: <b>{{ $booking->reference }}</b></div>
                        <span class="status tone-{{ $booking->current_status->tone() }}">{{ mb_strtoupper($booking->current_status->label()) }}</span></div>
                    <div class="bbody" style="grid-template-columns:minmax(0,1fr) auto">
                        <div class="details">
                            <h3>{{ $booking->seller->store_name }}</h3>
                            <div class="meta">
                                <span>&#9635; &nbsp; {{ $booking->starts_at->format('D') }}, {{ \App\Support\IstDate::date($booking->starts_at) }}</span>
                                <span>&#9711; &nbsp; {{ \App\Support\IstDate::time($booking->starts_at) }}</span>
                            </div>
                        </div>
                        <div class="price" style="grid-column:auto;text-align:right">{{ $booking->guests }} {{ \Illuminate\Support\Str::plural('guest', $booking->guests) }}</div>
                    </div>
                    <div class="bfoot">
                        <span class="hint">{{ $booking->current_status->hint() }}</span>
                        <div class="buttons">
                            @include('customer::engagement.rate-button', ['checklist' => \App\Support\Review\ReviewChecklist::of($booking), 'class' => 'btn orange', 'rateLabel' => 'Rate your visit'])
                            <a class="btn" href="{{ route('customer.table.show', ['id' => $booking->id]) }}" wire:navigate>View details</a>
                        </div>
                    </div>
                </article>
            @endforeach
            @if ($rows->hasPages())
                <nav class="pager" aria-label="Table booking pages">
                    <button type="button" class="pagebtn" wire:click="previousPage('tables')" @disabled($rows->onFirstPage())>&larr; Previous</button>
                    <span class="pagecount">Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
                    <button type="button" class="pagebtn" wire:click="nextPage('tables')" @disabled(! $rows->hasMorePages())>Next &rarr;</button>
                </nav>
            @endif
        </section>
    @endif
</div>
